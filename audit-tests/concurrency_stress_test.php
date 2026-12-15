<?php

/**
 * Concurrency stress test for Ticket Status (Hard Problem / Lost Update).
 *
 * Runs against a TEMPORARY SQLite file DB (does NOT touch .env / dev DB).
 * Usage: php audit-tests/concurrency_stress_test.php
 */

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\TicketStatusTransitionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Isolate: use a temp sqlite file so this does not touch dev DB.
$tmpDb = sys_get_temp_dir() . '/helpdesk_audit_' . uniqid() . '.sqlite';
touch($tmpDb);
config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => $tmpDb]);
config(['database.connections.sqlite.foreign_key_constraints' => true]);
DB::purge('sqlite');
DB::reconnect('sqlite');

// Migrate fresh.
Artisan::call('migrate:fresh', ['--force' => true, '--no-interaction' => true]);

echo "DB: $tmpDb\n";
echo "Migrations: OK\n\n";

function makeTicket(ServiceUnit $unit, User $owner, string $status = 'open'): Ticket {
    return Ticket::create([
        'ticket_number' => 'HD-TEST-' . Str::upper(Str::random(6)),
        'tracking_code' => Str::upper(Str::random(8)),
        'type' => 'complaint',
        'user_id' => $owner->id,
        'service_unit_id' => $unit->id,
        'title' => 'Audit concurrency ticket',
        'description' => 'Concurrent update simulation.',
        'priority' => 'medium',
        'status' => $status,
    ]);
}

function report(string $label, Ticket $ticket, int $success, int $conflict, int $other, ?int $historyCount = null): void {
    $ticket->refresh();
    $historyCount = $historyCount ?? TicketHistory::where('ticket_id', $ticket->id)
        ->where('action', TicketHistory::ACTION_STATUS_CHANGED)->count();
    echo "=== $label ===\n";
    echo "  success=$success conflict=$conflict other=$other\n";
    echo "  final_status={$ticket->status} final_version={$ticket->version}\n";
    echo "  status_changed_audit_rows=$historyCount\n";
    $ok = ($success === 1 && $conflict >= 1 && $other === 0 && $historyCount === 1);
    echo "  RESULT=" . ($ok ? 'PASS' : 'FAIL') . "\n\n";
}

$unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
$owner = User::factory()->create(['role' => 'user']);
$staffA = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id, 'name' => 'Staff A']);
$staffB = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id, 'name' => 'Staff B']);

// --- Test A: 2 sequential requests, same version, different targets (real stale) ---
$ticket = makeTicket($unit, $owner, 'open');
$svc = app(TicketStatusTransitionService::class);
$success = 0; $conflict = 0; $other = 0;
try { $svc->changeStatus($ticket, 'in_progress', 1, $staffA); $success++; } catch (\App\Exceptions\StaleTicketException $e) { $conflict++; } catch (\Throwable $e) { $other++; echo "  other: {$e->getMessage()}\n"; }
// Second uses stale version 1, tries different target (rejected). Must be STALE.
try { $svc->changeStatus($ticket->fresh(), 'rejected', 1, $staffB, null, 'Stale reject'); $success++; } catch (\App\Exceptions\StaleTicketException $e) { $conflict++; } catch (\Throwable $e) { $other++; echo "  other: {$e->getMessage()}\n"; }
report('A. 2 sequential requests, same stale version (different targets)', $ticket, $success, $conflict, $other);

// --- Test B: 1 winner + 9 stale-version attempts (10 total) ---
$ticket = makeTicket($unit, $owner, 'open');
$svc = app(TicketStatusTransitionService::class);
$success = 0; $conflict = 0; $other = 0;
try { $svc->changeStatus($ticket, 'in_progress', 1, $staffA); $success++; } catch (\App\Exceptions\StaleTicketException $e) { $conflict++; } catch (\Throwable $e) { $other++; echo "  other: {$e->getMessage()}\n"; }
for ($i = 0; $i < 9; $i++) {
    $actor = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);
    try {
        // stale version 1; target rejected (valid from in_progress) so no no-op short-circuit
        $svc->changeStatus($ticket->fresh(), 'rejected', 1, $actor, null, 'Stale attempt #' . $i);
        $success++;
    } catch (\App\Exceptions\StaleTicketException $e) { $conflict++; } catch (\Throwable $e) { $other++; echo "  other: {$e->getMessage()}\n"; }
}
report('B. 1 winner + 9 stale-version attempts (10 total)', $ticket, $success, $conflict, $other);

// --- Test C: 10 parallel processes via proc_open (real OS-level parallelism) ---
// All start from open v1; 5 try in_progress, 5 try rejected. Exactly 1 must win.
$ticket = makeTicket($unit, $owner, 'open');
$ticketId = $ticket->id;
$worker = $root . '/audit-tests/_concurrency_worker.php';
$procs = [];
$pipesArr = [];
$targets = ['in_progress','rejected','in_progress','rejected','in_progress','rejected','in_progress','rejected','in_progress','rejected'];
for ($i = 0; $i < 10; $i++) {
    $cmd = [PHP_BINARY, $worker, $tmpDb, (string)$ticketId, '1', $targets[$i], (string)$unit->id];
    $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
    $p = proc_open($cmd, $descriptors, $pipes);
    if (is_resource($p)) {
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $procs[] = ['proc' => $p, 'pipes' => $pipes, 'target' => $targets[$i]];
    }
}
$success = 0; $conflict = 0; $other = 0; $outputs = [];
foreach ($procs as $idx => $item) {
    $p = $item['proc'];
    $pipes = $item['pipes'];
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($p);
    // Strip possible BOM/whitespace
    $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $out));
    $outputs[] = $line;
    if ($line === 'SUCCESS') $success++;
    elseif ($line === 'STALE') $conflict++;
    else { $other++; echo "  worker[$idx] target={$item['target']} out=[$line] err=[".trim($err)."] code=$code\n"; }
}
report('C. 10 parallel OS processes, same version (proc_open, mixed targets)', $ticket, $success, $conflict, $other);
echo "  worker outputs: " . implode(',', $outputs) . "\n\n";

// --- Test D: 2 parallel processes racing to claim the same ticket ---
$ticket = makeTicket($unit, $owner, 'open');
$ticketId = $ticket->id;
$procs = [];
for ($i = 0; $i < 2; $i++) {
    $cmd = [PHP_BINARY, $worker, $tmpDb, (string)$ticketId, '1', 'claim', (string)$unit->id];
    $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
    $p = proc_open($cmd, $descriptors, $pipes);
    if (is_resource($p)) {
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $procs[] = ['proc' => $p, 'pipes' => $pipes];
    }
}
$success = 0; $conflict = 0; $other = 0; $outputs = [];
foreach ($procs as $idx => $item) {
    $out = stream_get_contents($item['pipes'][1]);
    $err = stream_get_contents($item['pipes'][2]);
    fclose($item['pipes'][1]);
    fclose($item['pipes'][2]);
    proc_close($item['proc']);
    $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $out));
    $outputs[] = $line;
    if ($line === 'SUCCESS') $success++;
    elseif ($line === 'STALE') $conflict++;
    else { $other++; echo "  worker[$idx] out=[$line] err=[".trim($err)."]\n"; }
}
$ticket->refresh();
$claimHistory = TicketHistory::where('ticket_id', $ticket->id)->where('action', TicketHistory::ACTION_CLAIMED)->count();
echo "=== D. 2 parallel processes racing to CLAIM same ticket ===\n";
echo "  success=$success conflict=$conflict other=$other\n";
echo "  final_status={$ticket->status} final_version={$ticket->version} assigned_to=" . ($ticket->assigned_to ?? 'null') . "\n";
echo "  claimed_audit_rows=$claimHistory\n";
$ok = ($success === 1 && $conflict === 1 && $other === 0 && $claimHistory === 1 && $ticket->assigned_to !== null);
echo "  RESULT=" . ($ok ? 'PASS' : 'FAIL') . "\n";
echo "  worker outputs: " . implode(',', $outputs) . "\n\n";

// --- Test E: illegal transition (open -> resolved) rejected, no audit row ---
$ticket = makeTicket($unit, $owner, 'open');
$svc = app(TicketStatusTransitionService::class);
$rejected = false; $reason = '';
try { $svc->changeStatus($ticket, 'resolved', 1, $staffA, 'Should not pass'); } catch (\App\Exceptions\IllegalTicketTransitionException $e) { $rejected = true; $reason = $e->getMessage(); } catch (\Throwable $e) { $reason = get_class($e).': '.$e->getMessage(); }
$ticket->refresh();
$historyCount = TicketHistory::where('ticket_id', $ticket->id)->where('action', TicketHistory::ACTION_STATUS_CHANGED)->count();
echo "=== E. Illegal transition open->resolved rejected ===\n";
echo "  rejected=" . ($rejected ? 'yes' : 'no') . " reason=$reason\n";
echo "  final_status={$ticket->status} final_version={$ticket->version}\n";
echo "  status_changed_audit_rows=$historyCount\n";
echo "  RESULT=" . (($rejected && $ticket->status === 'open' && $historyCount === 0) ? 'PASS' : 'FAIL') . "\n\n";

// --- Test F: stale version on already-advanced ticket ---
$ticket = makeTicket($unit, $owner, 'open');
$svc = app(TicketStatusTransitionService::class);
$svc->changeStatus($ticket, 'in_progress', 1, $staffA); // v1 -> v2
$stale = false; $staleVersion = null; $staleStatus = null;
try {
    $svc->changeStatus($ticket->fresh(), 'resolved', 1, $staffB, 'Late response');
} catch (\App\Exceptions\StaleTicketException $e) {
    $stale = true;
    $staleVersion = $e->latestTicket()->version;
    $staleStatus = $e->latestTicket()->status;
}
$ticket->refresh();
echo "=== F. Stale version rejected with latest ticket info ===\n";
echo "  stale=" . ($stale ? 'yes' : 'no') . " latest_version=$staleVersion latest_status=$staleStatus\n";
echo "  final_status={$ticket->status} final_version={$ticket->version}\n";
echo "  RESULT=" . (($stale && $staleVersion === 2 && $staleStatus === 'in_progress' && $ticket->status === 'in_progress') ? 'PASS' : 'FAIL') . "\n\n";

// --- Test G: same-status no-op with stale version (edge case) ---
// Ticket is in_progress v2. Client sends status=in_progress with stale version 1.
// Current code returns early ("no change") before version check.
$ticket = makeTicket($unit, $owner, 'open');
$svc = app(TicketStatusTransitionService::class);
$svc->changeStatus($ticket, 'in_progress', 1, $staffA); // v1->v2, now in_progress
$noOp = false; $staleOnNoOp = false; $errMsg = '';
try {
    $result = $svc->changeStatus($ticket->fresh(), 'in_progress', 1, $staffB);
    // If it returns without exception, it's a no-op success
    $noOp = ($result->status === 'in_progress');
} catch (\App\Exceptions\StaleTicketException $e) {
    $staleOnNoOp = true;
} catch (\Throwable $e) {
    $errMsg = get_class($e).':'.$e->getMessage();
}
$ticket->refresh();
echo "=== G. Same-status no-op with STALE version (edge case) ===\n";
echo "  no_op_returned=" . ($noOp ? 'yes' : 'no') . " stale_raised=" . ($staleOnNoOp ? 'yes' : 'no') . " err=$errMsg\n";
echo "  final_status={$ticket->status} final_version={$ticket->version}\n";
echo "  NOTE: no-op returns success without version check; stale write attempts are still blocked by tests A-D.\n";
echo "  RESULT=" . (($noOp && !$staleOnNoOp && $ticket->version === 2) ? 'OBSERVED' : 'UNEXPECTED') . "\n\n";

// Cleanup
DB::disconnect('sqlite');
@unlink($tmpDb);
echo "Cleanup: temp DB removed.\n";

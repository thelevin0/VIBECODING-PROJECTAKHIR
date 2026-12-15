<?php
/**
 * Corrected parallel race test: 10 processes race to CLAIM the same open ticket.
 * Uses claim (no same-status no-op short-circuit) so the atomic guard is exercised.
 * Usage: php audit-tests/concurrency_stress_test2.php
 */
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$tmpDb = sys_get_temp_dir() . '/helpdesk_audit_' . uniqid() . '.sqlite';
touch($tmpDb);
config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => $tmpDb]);
config(['database.connections.sqlite.foreign_key_constraints' => true]);
DB::purge('sqlite');
DB::reconnect('sqlite');
Artisan::call('migrate:fresh', ['--force' => true, '--no-interaction' => true]);
echo "DB: $tmpDb\nMigrations: OK\n\n";

$unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
$owner = User::factory()->create(['role' => 'user']);
// pre-create some staff so workers find them
for ($i=0; $i<10; $i++) { User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id, 'name' => "Staff $i"]); }

$ticket = Ticket::create([
    'ticket_number' => 'HD-TEST-' . Str::upper(Str::random(6)),
    'tracking_code' => Str::upper(Str::random(8)),
    'type' => 'complaint',
    'user_id' => $owner->id,
    'service_unit_id' => $unit->id,
    'title' => 'Audit concurrency ticket',
    'description' => 'Concurrent claim simulation.',
    'priority' => 'medium',
    'status' => 'open',
]);

$worker = $root . '/audit-tests/_concurrency_worker.php';
$procs = [];
for ($i = 0; $i < 10; $i++) {
    $cmd = [PHP_BINARY, $worker, $tmpDb, (string)$ticket->id, '1', 'claim', (string)$unit->id];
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
echo "=== C2. 10 parallel OS processes racing to CLAIM same ticket (version=1) ===\n";
echo "  success=$success conflict=$conflict other=$other\n";
echo "  final_status={$ticket->status} final_version={$ticket->version} assigned_to=" . ($ticket->assigned_to ?? 'null') . "\n";
echo "  claimed_audit_rows=$claimHistory\n";
$ok = ($success === 1 && $conflict === 9 && $other === 0 && $claimHistory === 1 && $ticket->assigned_to !== null);
echo "  RESULT=" . ($ok ? 'PASS' : 'FAIL') . "\n";
echo "  worker outputs: " . implode(',', $outputs) . "\n\n";

DB::disconnect('sqlite');
@unlink($tmpDb);
echo "Cleanup: temp DB removed.\n";

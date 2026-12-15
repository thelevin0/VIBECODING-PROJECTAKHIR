<?php
// Worker for concurrency_stress_test.php - runs in a separate OS process.
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketManagementService;
use App\Services\TicketStatusTransitionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

[$script, $dbPath, $ticketId, $version, $action, $unitId] = $argv;

config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => $dbPath]);
config(['database.connections.sqlite.foreign_key_constraints' => true]);
DB::purge('sqlite');
DB::reconnect('sqlite');

try {
    $ticket = Ticket::findOrFail((int)$ticketId);
    $actor = User::where('role', 'staff')->where('service_unit_id', (int)$unitId)->first();
    if (!$actor) {
        $actor = User::factory()->create(['role' => 'staff', 'service_unit_id' => (int)$unitId]);
    }

    if ($action === 'claim') {
        $svc = app(TicketManagementService::class);
        $svc->claim($ticket, (int)$version, $actor);
        echo "SUCCESS";
    } else {
        $svc = app(TicketStatusTransitionService::class);
        $svc->changeStatus($ticket, $action, (int)$version, $actor);
        echo "SUCCESS";
    }
} catch (\App\Exceptions\StaleTicketException $e) {
    echo "STALE";
} catch (\App\Exceptions\IllegalTicketTransitionException $e) {
    echo "ILLEGAL";
} catch (\Throwable $e) {
    echo "ERROR:" . get_class($e) . ":" . $e->getMessage();
}

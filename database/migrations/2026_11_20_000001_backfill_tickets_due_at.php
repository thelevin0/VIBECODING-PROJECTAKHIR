<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi due_at pada tiket lama yang dibuat sebelum aturan SLA diterapkan.
     * Tidak mengubah skema; hanya mengisi data yang masih null.
     */
    public function up(): void
    {
        DB::table('tickets')
            ->whereNull('due_at')
            ->chunkById(100, function ($tickets) {
                foreach ($tickets as $ticket) {
                    $hours = (int) config('sla.hours.'.$ticket->priority, 24);

                    DB::table('tickets')
                        ->where('id', $ticket->id)
                        ->update([
                            'due_at' => Carbon::parse($ticket->created_at)->addHours($hours),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Backfill sengaja tidak dibatalkan agar riwayat SLA tidak hilang.
    }
};

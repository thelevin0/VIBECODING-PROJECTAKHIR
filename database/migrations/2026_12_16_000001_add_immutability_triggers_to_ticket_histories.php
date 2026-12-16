<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Trigger MySQL menjaga ticket_histories tetap append-only meskipun
     * UPDATE/DELETE dikirim langsung lewat SQL, di luar Eloquent.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS ticket_histories_before_update');
        DB::unprepared("CREATE TRIGGER ticket_histories_before_update BEFORE UPDATE ON ticket_histories FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ticket_histories bersifat append-only: UPDATE ditolak'");

        DB::unprepared('DROP TRIGGER IF EXISTS ticket_histories_before_delete');
        DB::unprepared("CREATE TRIGGER ticket_histories_before_delete BEFORE DELETE ON ticket_histories FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ticket_histories bersifat append-only: DELETE ditolak'");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS ticket_histories_before_update');
        DB::unprepared('DROP TRIGGER IF EXISTS ticket_histories_before_delete');
    }
};

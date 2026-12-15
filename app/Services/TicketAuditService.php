<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Carbon\Carbon;

/**
 * Satu-satunya penulis baris ticket_histories.
 * Dipanggil di dalam transaksi yang sama dengan perubahan data tiket.
 */
class TicketAuditService
{
    /**
     * @param  Carbon|null  $at  Hanya untuk data contoh/seeder yang dibuat mundur.
     */
    public function record(
        Ticket $ticket,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note = null,
        ?User $actor = null,
        ?string $ipAddress = null,
        ?Carbon $at = null,
    ): TicketHistory {
        $attributes = [
            'ticket_id' => $ticket->id,
            'user_id' => $actor?->id,
            // Nama pelaku disalin supaya identitas tetap terbaca bila akun dihapus.
            'actor_name' => $actor?->name,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'version' => $ticket->version,
            'note' => $note,
            'ip_address' => $ipAddress ?? request()->ip(),
        ];

        if ($at) {
            $attributes['created_at'] = $at;
            $attributes['updated_at'] = $at;
        }

        // forceCreate dipakai karena timestamp diisi service, bukan request pengguna.
        return TicketHistory::forceCreate($attributes);
    }
}

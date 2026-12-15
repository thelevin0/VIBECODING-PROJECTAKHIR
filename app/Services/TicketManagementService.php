<?php

namespace App\Services;

use App\Exceptions\StaleTicketException;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan data tiket selain status (assign/pindah unit) memakai optimistic
 * locking yang sama, supaya aksi admin tidak menimpa perubahan petugas lain.
 */
class TicketManagementService
{
    public function __construct(private TicketAuditService $audit) {}

    public function assign(
        Ticket $ticket,
        int $expectedVersion,
        ?int $assignedTo,
        ?User $actor = null,
    ): Ticket {
        $assignee = $assignedTo ? User::find($assignedTo) : null;

        $note = $assignee
            ? 'Petugas penangani diubah menjadi '.$assignee->name.'.'
            : 'Penugasan petugas dikosongkan.';

        return $this->commit(
            $ticket,
            $expectedVersion,
            ['assigned_to' => $assignedTo],
            TicketHistory::ACTION_ASSIGNED,
            $note,
            $actor,
        );
    }

    /**
     * Teknisi mengambil tiket yang belum ditugaskan di unitnya.
     */
    public function claim(Ticket $ticket, int $expectedVersion, User $actor): Ticket
    {
        return $this->commit(
            $ticket,
            $expectedVersion,
            ['assigned_to' => $actor->id],
            TicketHistory::ACTION_CLAIMED,
            'Laporan diambil oleh '.$actor->name.'.',
            $actor,
        );
    }

    public function move(
        Ticket $ticket,
        int $expectedVersion,
        int $serviceUnitId,
        ?User $actor = null,
    ): Ticket {
        $unit = ServiceUnit::findOrFail($serviceUnitId);
        $update = ['service_unit_id' => $serviceUnitId];

        // Petugas lama tidak otomatis menangani unit baru.
        if ($ticket->assignee && $ticket->assignee->service_unit_id !== $serviceUnitId) {
            $update['assigned_to'] = null;
        }

        return $this->commit(
            $ticket,
            $expectedVersion,
            $update,
            TicketHistory::ACTION_MOVED,
            'Laporan dipindahkan ke unit '.$unit->name.'.',
            $actor,
        );
    }

    /**
     * Update bersyarat + audit ditulis dalam satu transaksi yang sama.
     *
     * @param  array<string, mixed>  $update
     */
    private function commit(
        Ticket $ticket,
        int $expectedVersion,
        array $update,
        string $action,
        string $note,
        ?User $actor,
    ): Ticket {
        $data = array_merge($update, [
            'version' => DB::raw('version + 1'),
            'updated_at' => now(),
        ]);

        $fresh = DB::transaction(function () use ($ticket, $data, $expectedVersion, $action, $note, $actor) {
            $affected = Ticket::query()
                ->where('id', $ticket->id)
                ->where('version', $expectedVersion)
                ->update($data);

            if ($affected === 0) {
                return null;
            }

            $updated = Ticket::findOrFail($ticket->id);

            $this->audit->record(
                ticket: $updated,
                action: $action,
                fromStatus: null,
                toStatus: $updated->status,
                note: $note,
                actor: $actor ?? auth()->user(),
            );

            return $updated;
        });

        if ($fresh === null) {
            // Baca di luar transaksi agar tidak terkena snapshot REPEATABLE READ MySQL.
            throw new StaleTicketException(Ticket::findOrFail($ticket->id));
        }

        return $fresh;
    }
}

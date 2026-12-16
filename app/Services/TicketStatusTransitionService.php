<?php

namespace App\Services;

use App\Exceptions\IllegalTicketTransitionException;
use App\Exceptions\StaleTicketException;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * SATU-SATUNYA tempat status tiket diubah. Dipakai panel web dan (nanti) REST API.
 *
 * Dua lapis perlindungan terhadap Lost Update Anomaly:
 * 1. State machine: transisi ilegal ditolak sebelum menulis.
 * 2. Optimistic locking: UPDATE ... WHERE id = ? AND version = ?, lalu cek baris terpengaruh.
 */
class TicketStatusTransitionService
{
    public function __construct(private TicketAuditService $audit) {}

    /**
     * @throws IllegalTicketTransitionException
     * @throws StaleTicketException
     */
    public function changeStatus(
        Ticket $ticket,
        string $toStatus,
        int $expectedVersion,
        ?User $actor = null,
        ?string $officialResponse = null,
        ?string $rejectionReason = null,
    ): Ticket {
        $fromStatus = $ticket->status;

        // Tidak ada perubahan status.
        if ($fromStatus === $toStatus) {
            if ($ticket->version !== $expectedVersion) {
                throw new StaleTicketException(Ticket::findOrFail($ticket->id));
            }

            return $ticket->fresh() ?? $ticket;
        }

        if (! self::isTransitionAllowed($fromStatus, $toStatus)) {
            throw new IllegalTicketTransitionException($fromStatus, $toStatus);
        }

        $data = [
            'status' => $toStatus,
            'version' => DB::raw('version + 1'),
            'updated_at' => now(),
        ];
        $note = null;

        if ($toStatus === 'resolved') {
            if (trim((string) $officialResponse) === '') {
                throw new \InvalidArgumentException('Tanggapan resmi wajib diisi untuk status selesai.');
            }

            $data['official_response'] = $officialResponse;
            $data['responded_at'] = $ticket->responded_at ?? now();
            $data['resolved_at'] = $ticket->resolved_at ?? now();
            $note = $officialResponse;
        } elseif ($toStatus === 'rejected') {
            if (trim((string) $rejectionReason) === '') {
                throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
            }

            $data['official_response'] = $rejectionReason;
            $data['responded_at'] = $ticket->responded_at ?? now();
            $note = 'Ditolak: '.$rejectionReason;
        }

        // Perubahan status + audit trail harus berhasil atau gagal bersamaan.
        $result = DB::transaction(function () use (
            $ticket,
            $data,
            $fromStatus,
            $toStatus,
            $expectedVersion,
            $actor,
            $note
        ) {
            $affected = Ticket::query()
                ->where('id', $ticket->id)
                ->where('version', $expectedVersion)
                ->update($data);

            if ($affected === 0) {
                return ['stale' => true];
            }

            $fresh = Ticket::findOrFail($ticket->id);

            $this->audit->record(
                ticket: $fresh,
                action: TicketHistory::ACTION_STATUS_CHANGED,
                fromStatus: $fromStatus,
                toStatus: $toStatus,
                note: $note,
                actor: $actor ?? auth()->user(),
            );

            return ['stale' => false, 'ticket' => $fresh];
        });

        if ($result['stale']) {
            // Baca di luar transaksi supaya tidak terkena snapshot REPEATABLE READ MySQL.
            throw new StaleTicketException(Ticket::findOrFail($ticket->id));
        }

        return $result['ticket'];
    }

    /**
     * Dipakai Form Request/web maupun calon validator API sebagai satu sumber aturan.
     */
    public static function isTransitionAllowed(string $from, string $to): bool
    {
        return in_array($to, self::allowedStatuses($from), true);
    }

    /**
     * @return array<int, string>
     */
    public static function allowedStatuses(string $from): array
    {
        return Ticket::TRANSITIONS[$from] ?? [];
    }
}

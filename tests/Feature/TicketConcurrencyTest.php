<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * P0-5: Lost Update Anomaly.
 *
 * Simulasi deterministik untuk dua petugas yang membuka form yang sama (versi 1)
 * lalu menyimpan hampir bersamaan. Yang pertama menang, yang kedua ditolak.
 * Di API, StaleTicketException akan dipetakan ke HTTP 409 Conflict.
 */
class TicketConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_requests_reading_the_same_version_only_one_succeeds(): void
    {
        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $owner = User::factory()->create(['role' => 'user']);
        $firstStaff = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);
        $secondStaff = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);

        $ticket = Ticket::create([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $owner->id,
            'service_unit_id' => $unit->id,
            'title' => 'Laporan konkurensi',
            'description' => 'Dua petugas mengubah tiket yang sama.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        // Dua permintaan memuat versi yang sama sebelum ada yang menyimpan.
        $firstRead = Ticket::findOrFail($ticket->id);
        $secondRead = Ticket::findOrFail($ticket->id);
        $this->assertSame(1, $firstRead->version);
        $this->assertSame(1, $secondRead->version);

        $this->actingAs($firstStaff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $firstRead->version,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Permintaan kedua memakai versi basi: harus kalah, bukan menimpa.
        $this->actingAs($secondStaff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => $secondRead->version,
                'official_response' => 'Tanggapan dari permintaan kedua.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Tiket sudah diubah petugas lain')
            ->assertSessionHas('stale_ticket_version', 2)
            ->assertSessionHas('stale_ticket_status', 'in_progress');

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame(2, $ticket->version);
        $this->assertNull($ticket->official_response);

        // Satu perubahan.status + audit, bukan dua.
        $this->assertSame(1, TicketHistory::where('ticket_id', $ticket->id)
            ->where('action', TicketHistory::ACTION_STATUS_CHANGED)
            ->count());
    }
}

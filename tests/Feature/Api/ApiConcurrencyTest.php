<?php

namespace Tests\Feature\Api;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Poin 9 audit: dua permintaan API bersamaan pada tiket yang sama,
 * hanya satu yang berhasil; yang kedua mendapat 409 + data terbaru.
 */
class ApiConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_api_requests_with_the_same_version_return_200_and_409(): void
    {
        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $owner = User::factory()->create(['role' => 'user']);
        $first = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);
        $second = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);

        $ticket = Ticket::create([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $owner->id,
            'service_unit_id' => $unit->id,
            'title' => 'Laporan konkurensi API',
            'description' => 'Dua teknisi mengubah tiket yang sama.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        // Kedua klien membaca versi 1 sebelum ada yang menyimpan.
        $staleVersion = $ticket->version;

        $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'in_progress',
            'version' => $staleVersion,
        ], $this->authHeaders($first))
            ->assertOk()
            ->assertJsonPath('ticket.version', 2);

        $conflict = $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'resolved',
            'version' => $staleVersion,
            'official_response' => 'Tanggapan dari teknisi kedua.',
        ], $this->authHeaders($second))
            ->assertConflict()
            ->assertJsonPath('code', 'STALE_TICKET_VERSION')
            ->assertJsonPath('message', 'Tiket sudah diubah petugas lain.')
            ->assertJsonPath('latest_ticket.version', 2)
            ->assertJsonPath('latest_ticket.status', 'in_progress');

        $this->assertSame(2, $conflict->json('latest_ticket.version'));

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame(2, $ticket->version);
        $this->assertNull($ticket->official_response);

        $this->assertSame(1, TicketHistory::where('ticket_id', $ticket->id)
            ->where('action', TicketHistory::ACTION_STATUS_CHANGED)
            ->count());
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api-test')->plainTextToken];
    }
}

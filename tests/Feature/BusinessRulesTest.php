<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Satu tempat untuk aturan bisnis utama yang disebutkan di docs/01-PRD.md.
 */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private ServiceUnit $akademik;

    private User $owner;

    private User $otherUser;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->akademik = ServiceUnit::create(['name' => 'Akademik']);
        $this->owner = User::factory()->create(['role' => 'user']);
        $this->otherUser = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->it->id,
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_user_cannot_see_another_users_ticket(): void
    {
        $mine = $this->makeTicket(['user_id' => $this->owner->id, 'title' => 'LAPORAN_SAYA_14']);
        $theirs = $this->makeTicket(['user_id' => $this->otherUser->id, 'title' => 'LAPORAN_ORANG_LAIN_14']);

        $this->actingAs($this->owner)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('LAPORAN_SAYA_14')
            ->assertDontSee('LAPORAN_ORANG_LAIN_14');

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $theirs))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $mine))
            ->assertOk()
            ->assertSee('LAPORAN_SAYA_14');
    }

    public function test_staff_can_only_access_their_unit(): void
    {
        $mine = $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'title' => 'TIKET_IT_14',
        ]);
        $theirs = $this->makeTicket([
            'service_unit_id' => $this->akademik->id,
            'title' => 'TIKET_AKADEMIK_14',
        ]);

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('TIKET_IT_14')
            ->assertDontSee('TIKET_AKADEMIK_14');

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $theirs))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $theirs), [
                'status' => 'in_progress',
                'version' => $theirs->version,
            ])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('comments.store', $theirs), ['body' => 'Komentar lintas unit'])
            ->assertForbidden();

        $this->assertSame('open', $theirs->fresh()->status);
        $this->assertSame(0, $theirs->comments()->count());
    }

    public function test_anonymous_report_does_not_store_reporter_identity(): void
    {
        $reporter = User::factory()->create([
            'name' => 'Pelapor Asli Rahasia',
            'email' => 'pelapor-asli@example.com',
            'role' => 'user',
        ]);

        // Form anonim tetap bisa dipakai walau ada pengguna yang sedang login.
        $this->actingAs($reporter)
            ->post(route('anonymous.store'), [
                'type' => 'complaint',
                'service_unit_id' => $this->it->id,
                'title' => 'Laporan tanpa identitas',
                'description' => 'Laporan ini sengaja dikirim tanpa identitas pelapor.',
                'priority' => 'medium',
            ])
            ->assertRedirect(route('anonymous.created'));

        $ticket = Ticket::firstOrFail();
        $this->assertTrue($ticket->is_anonymous);
        $this->assertNull($ticket->user_id);
        $this->assertNull($ticket->reporter_name);
        $this->assertNull($ticket->reporter_email);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'user_id' => null,
            'reporter_name' => null,
            'reporter_email' => null,
        ]);

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Pelapor Asli Rahasia')
            ->assertDontSee('pelapor-asli@example.com');
    }

    public function test_resolved_without_official_response_is_rejected(): void
    {
        $ticket = $this->makeTicket(['status' => 'open']);

        // Sesuai state machine: open -> in_progress -> resolved.
        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $ticket->refresh();

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => $ticket->version,
            ])
            ->assertSessionHasErrors('official_response');

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => $ticket->version,
                'official_response' => '',
            ])
            ->assertSessionHasErrors('official_response');

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertNull($ticket->official_response);
        $this->assertNull($ticket->resolved_at);
        $this->assertSame(1, TicketHistory::where('ticket_id', $ticket->id)->count());
    }

    public function test_rejected_without_reason_is_rejected(): void
    {
        $ticket = $this->makeTicket(['status' => 'in_progress']);

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'rejected',
                'version' => $ticket->version,
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('in_progress', $ticket->fresh()->status);
        $this->assertSame(0, TicketHistory::where('ticket_id', $ticket->id)->count());

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'rejected',
                'version' => $ticket->version,
                'rejection_reason' => 'Laporan di luar cakupan unit layanan ini.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('rejected', $ticket->status);
        $this->assertSame('Laporan di luar cakupan unit layanan ini.', $ticket->official_response);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => 'rejected',
        ]);
    }

    public function test_internal_note_does_not_appear_on_public_tracking_page(): void
    {
        $ticket = $this->makeTicket([
            'status' => 'resolved',
            'official_response' => 'Tanggapan resmi untuk pelapor.',
        ]);

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->staff->id,
            'body' => 'CATATAN_INTERNAL_RAHASIA_14',
            'is_internal' => true,
        ]);

        // Pastikan catatan benar-benar tersimpan dan terlihat oleh staff.
        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('CATATAN_INTERNAL_RAHASIA_14');

        $this->post(route('track.show'), [
            'ticket_number' => $ticket->ticket_number,
            'tracking_code' => $ticket->tracking_code,
        ])
            ->assertOk()
            ->assertSee('Tanggapan resmi untuk pelapor.')
            ->assertDontSee('CATATAN_INTERNAL_RAHASIA_14');
    }

    public function test_rating_can_only_be_submitted_once(): void
    {
        $ticket = $this->makeTicket(['status' => 'resolved']);

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), [
                'rating' => 5,
                'feedback' => 'Penilaian pertama.',
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), [
                'rating' => 1,
                'feedback' => 'Penilaian kedua yang harus ditolak.',
            ])
            ->assertForbidden();

        $ticket->refresh();
        $this->assertSame(5, $ticket->rating);
        $this->assertSame('Penilaian pertama.', $ticket->feedback);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertDontSee('Beri Penilaian');
    }

    public function test_closed_ticket_cannot_be_replied(): void
    {
        $ticket = $this->makeTicket(['status' => 'closed']);

        $this->actingAs($this->owner)
            ->post(route('comments.store', $ticket), ['body' => 'Balasan dari pelapor'])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('comments.store', $ticket), ['body' => 'Balasan dari petugas'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('comments.store', $ticket), ['body' => 'Balasan dari admin'])
            ->assertForbidden();

        $this->assertSame(0, $ticket->comments()->count());
        $this->assertDatabaseCount('ticket_comments', 0);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(6)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan uji aturan bisnis',
            'description' => 'Deskripsi laporan uji aturan bisnis.',
            'priority' => 'medium',
            'status' => 'open',
        ], $overrides));
    }
}

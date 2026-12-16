<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTicketTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private ServiceUnit $akademik;

    private User $owner;

    private User $staff;

    private User $otherStaff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->akademik = ServiceUnit::create(['name' => 'Akademik']);

        $this->owner = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->it->id,
        ]);
        $this->otherStaff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->akademik->id,
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_staff_only_sees_their_unit_and_admin_sees_all(): void
    {
        $this->makeTicket(['service_unit_id' => $this->it->id, 'title' => 'TIKET_IT_UNIK']);
        $this->makeTicket(['service_unit_id' => $this->akademik->id, 'title' => 'TIKET_AKADEMIK_UNIK']);

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('TIKET_IT_UNIK')
            ->assertDontSee('TIKET_AKADEMIK_UNIK');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('TIKET_IT_UNIK')
            ->assertSee('TIKET_AKADEMIK_UNIK');

        $this->actingAs($this->owner)
            ->get(route('admin.tickets.index'))
            ->assertForbidden();
    }

    public function test_admin_index_filters_by_type_unit_status_priority_and_search(): void
    {
        $this->makeTicket([
            'type' => 'suggestion',
            'status' => 'resolved',
            'priority' => 'low',
            'service_unit_id' => $this->it->id,
            'title' => 'SARAN_UNIK_FILTER',
        ]);
        $this->makeTicket([
            'type' => 'complaint',
            'status' => 'open',
            'priority' => 'urgent',
            'service_unit_id' => $this->akademik->id,
            'title' => 'PENGADUAN_UNIK_FILTER',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index', ['type' => 'suggestion']))
            ->assertOk()
            ->assertSee('SARAN_UNIK_FILTER')
            ->assertDontSee('PENGADUAN_UNIK_FILTER');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index', ['status' => 'open']))
            ->assertDontSee('SARAN_UNIK_FILTER')
            ->assertSee('PENGADUAN_UNIK_FILTER');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index', ['priority' => 'urgent']))
            ->assertDontSee('SARAN_UNIK_FILTER')
            ->assertSee('PENGADUAN_UNIK_FILTER');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index', ['service_unit_id' => $this->it->id]))
            ->assertSee('SARAN_UNIK_FILTER')
            ->assertDontSee('PENGADUAN_UNIK_FILTER');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index', ['q' => 'PENGADUAN_UNIK']))
            ->assertSee('PENGADUAN_UNIK_FILTER')
            ->assertDontSee('SARAN_UNIK_FILTER');
    }

    public function test_resolved_requires_official_response_and_writes_history(): void
    {
        $ticket = $this->makeTicket(['status' => 'open']);

        // State machine: open -> in_progress harus terjadi lebih dulu.
        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame(2, $ticket->version);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => $ticket->version,
            ])
            ->assertSessionHasErrors('official_response');

        $this->assertSame('in_progress', $ticket->fresh()->status);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => $ticket->version,
                'official_response' => 'Tim IT sudah memperbaiki jaringan.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertSame(3, $ticket->version);
        $this->assertSame('Tim IT sudah memperbaiki jaringan.', $ticket->official_response);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->responded_at);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->staff->id,
            'from_status' => 'in_progress',
            'to_status' => 'resolved',
            'note' => 'Tim IT sudah memperbaiki jaringan.',
        ]);
    }

    public function test_illegal_transitions_are_rejected(): void
    {
        $open = $this->makeTicket(['status' => 'open']);
        $resolved = $this->makeTicket(['status' => 'resolved']);
        $closed = $this->makeTicket(['status' => 'closed']);
        $rejected = $this->makeTicket(['status' => 'rejected']);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $open), [
                'status' => 'resolved',
                'version' => $open->version,
                'official_response' => 'Transisi ini harus ditolak.',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $resolved), [
                'status' => 'open',
                'version' => $resolved->version,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $closed), [
                'status' => 'in_progress',
                'version' => $closed->version,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $rejected), [
                'status' => 'in_progress',
                'version' => $rejected->version,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('open', $open->fresh()->status);
        $this->assertSame('resolved', $resolved->fresh()->status);
        $this->assertSame('closed', $closed->fresh()->status);
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(0, TicketHistory::where('ticket_id', $open->id)->count());
    }

    public function test_stale_version_is_rejected_and_latest_data_is_reloaded(): void
    {
        $ticket = $this->makeTicket(['status' => 'open']);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(2, $ticket->version);

        // Teknisi kedua masih memegang versi 1 yang sudah kadaluarsa.
        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'resolved',
                'version' => 1,
                'official_response' => 'Tanggapan dari teknisi kedua.',
            ])
            ->assertSessionHas('error', 'Tiket sudah diubah petugas lain')
            ->assertSessionHas('stale_ticket_version', 2)
            ->assertSessionHas('stale_ticket_status', 'in_progress');

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame(2, $ticket->version);
        $this->assertNull($ticket->official_response);
        $this->assertDatabaseCount('ticket_histories', 1);

        // Form memakai versi terbaru setelah konflik.
        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('name="version" value="2"', false);
    }

    public function test_rejected_requires_reason_and_writes_history(): void
    {
        $ticket = $this->makeTicket(['status' => 'in_progress']);

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'rejected',
                'version' => $ticket->version,
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'rejected',
                'version' => $ticket->version,
                'rejection_reason' => 'Laporan di luar cakupan unit ini.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('rejected', $ticket->status);
        $this->assertSame('Laporan di luar cakupan unit ini.', $ticket->official_response);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => 'in_progress',
            'to_status' => 'rejected',
            'note' => 'Ditolak: Laporan di luar cakupan unit ini.',
        ]);
    }

    public function test_staff_cannot_change_status_outside_their_unit(): void
    {
        $ticket = $this->makeTicket(['service_unit_id' => $this->akademik->id]);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertForbidden();
    }

    public function test_only_admin_can_assign_and_validation_requires_staff(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.assign', $ticket), [
                'assigned_to' => $this->staff->id,
                'version' => $ticket->version,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.assign', $ticket), [
                'assigned_to' => $this->owner->id,
                'version' => $ticket->version,
            ])
            ->assertSessionHasErrors('assigned_to');

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.assign', $ticket), [
                'assigned_to' => $this->staff->id,
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame($this->staff->id, $ticket->assigned_to);
        $this->assertSame(2, $ticket->version);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_ASSIGNED,
            'version' => 2,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_only_admin_can_move_ticket_and_assignee_is_cleared(): void
    {
        $ticket = $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'assigned_to' => $this->staff->id,
        ]);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.move', $ticket), [
                'service_unit_id' => $this->akademik->id,
                'version' => $ticket->version,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.move', $ticket), [
                'service_unit_id' => $this->akademik->id,
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame($this->akademik->id, $ticket->service_unit_id);
        $this->assertNull($ticket->assigned_to);
        $this->assertSame(2, $ticket->version);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_MOVED,
            'version' => 2,
        ]);
    }

    public function test_admin_detail_shows_all_actions_but_staff_only_sees_status(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Aksi Penanganan')
            ->assertSee('Ubah Status')
            ->assertSee('Teknisi Penangani')
            ->assertSee('Pindahkan ke Unit');

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Aksi Penanganan')
            ->assertSee('Ubah Status')
            ->assertDontSee('Teknisi Penangani')
            ->assertDontSee('Pindahkan ke Unit');
    }

    public function test_staff_cannot_open_detail_of_other_unit_ticket(): void
    {
        $ticket = $this->makeTicket(['service_unit_id' => $this->akademik->id]);

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_unchanged_status_does_not_add_history(): void
    {
        $ticket = $this->makeTicket(['status' => 'in_progress']);
        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'to_status' => 'open',
        ]);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertSessionHas('info');

        $this->assertDatabaseCount('ticket_histories', 1);
    }

    public function test_same_status_with_stale_version_is_treated_as_conflict(): void
    {
        $ticket = $this->makeTicket(['status' => 'in_progress']);

        $this->actingAs($this->staff)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => 999,
            ])
            ->assertSessionHas('error', 'Tiket sudah diubah petugas lain');
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan panel admin',
            'description' => 'Deskripsi laporan panel admin.',
            'priority' => 'medium',
            'status' => 'open',
        ], $overrides));
    }
}

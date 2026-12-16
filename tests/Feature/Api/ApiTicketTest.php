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

class ApiTicketTest extends TestCase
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
        $this->staff = User::factory()->create(['role' => 'staff', 'service_unit_id' => $this->it->id]);
        $this->otherStaff = User::factory()->create(['role' => 'staff', 'service_unit_id' => $this->it->id]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_index_is_scoped_by_role(): void
    {
        $mine = $this->makeTicket(['title' => 'TIKET_API_PEMILIK', 'user_id' => $this->owner->id]);
        $other = $this->makeTicket(['title' => 'TIKET_API_LAIN', 'user_id' => User::factory()->create()->id]);
        $otherUnit = $this->makeTicket([
            'title' => 'TIKET_API_UNIT_LAIN',
            'service_unit_id' => $this->akademik->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->getJson('/api/tickets', $this->authHeaders($this->owner))
            ->assertOk()
            ->assertSee('TIKET_API_PEMILIK')
            ->assertDontSee('TIKET_API_LAIN')
            ->assertDontSee('TIKET_API_UNIT_LAIN');

        $this->getJson('/api/tickets', $this->authHeaders($this->staff))
            ->assertOk()
            ->assertSee('TIKET_API_PEMILIK')
            ->assertSee('TIKET_API_LAIN')
            ->assertDontSee('TIKET_API_UNIT_LAIN');

        $this->getJson('/api/tickets', $this->authHeaders($this->admin))
            ->assertOk()
            ->assertSee('TIKET_API_PEMILIK')
            ->assertSee('TIKET_API_UNIT_LAIN');

        $this->assertNotSame($mine->id, $other->id);
    }

    public function test_store_creates_ticket_with_version_and_one_time_tracking_code(): void
    {
        $response = $this->postJson('/api/tickets', [
            'type' => 'complaint',
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan lewat API',
            'description' => 'Deskripsi laporan yang dibuat melalui endpoint API.',
            'priority' => 'medium',
        ], $this->authHeaders($this->owner))
            ->assertCreated()
            ->assertJsonPath('data.version', 1)
            ->assertJsonStructure(['tracking_code', 'data' => ['id', 'status', 'version']]);

        $this->assertStringStartsWith('HD-', $response->json('data.ticket_number'));

        $ticket = Ticket::findOrFail($response->json('data.id'));
        $this->assertSame($this->owner->id, $ticket->user_id);
        $this->assertSame($response->json('tracking_code'), $ticket->tracking_code);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_CREATED,
            'version' => 1,
        ]);
    }

    public function test_staff_cannot_create_ticket_via_api(): void
    {
        $this->postJson('/api/tickets', $this->ticketPayload([
            'title' => 'Laporan oleh teknisi',
        ]), $this->authHeaders($this->staff))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_admin_cannot_create_ticket_via_api(): void
    {
        $this->postJson('/api/tickets', $this->ticketPayload([
            'title' => 'Laporan oleh admin',
        ]), $this->authHeaders($this->admin))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_guest_cannot_create_ticket_via_api(): void
    {
        $this->postJson('/api/tickets', $this->ticketPayload())
            ->assertUnauthorized();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_show_returns_json_403_for_another_unit(): void
    {
        $ticket = $this->makeTicket(['service_unit_id' => $this->akademik->id]);

        $this->getJson('/api/tickets/'.$ticket->id, $this->authHeaders($this->staff))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->getJson('/api/tickets/'.$ticket->id, $this->authHeaders($this->admin))
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id);
    }

    public function test_status_change_uses_state_machine_and_version(): void
    {
        $ticket = $this->makeTicket();

        $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'resolved',
            'version' => $ticket->version,
            'official_response' => 'Laporan selesai ditangani.',
        ], $this->authHeaders($this->staff))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'in_progress',
            'version' => $ticket->version,
        ], $this->authHeaders($this->staff))
            ->assertOk()
            ->assertJsonPath('ticket.status', 'in_progress')
            ->assertJsonPath('ticket.version', 2);

        $ticket->refresh();
        $this->assertSame(2, $ticket->version);
    }

    public function test_same_status_with_stale_version_returns_409(): void
    {
        $ticket = $this->makeTicket(['status' => 'open']);

        $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'open',
            'version' => 999,
        ], $this->authHeaders($this->staff))
            ->assertConflict()
            ->assertJsonPath('code', 'STALE_TICKET_VERSION')
            ->assertJsonPath('latest_ticket.version', $ticket->fresh()->version);
    }

    public function test_status_validation_requires_official_response_when_resolved(): void
    {
        $ticket = $this->makeTicket(['status' => 'in_progress']);

        $this->patchJson('/api/tickets/'.$ticket->id.'/status', [
            'status' => 'resolved',
            'version' => $ticket->version,
        ], $this->authHeaders($this->staff))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('official_response');
    }

    public function test_claim_records_audit_and_only_one_technician_wins(): void
    {
        $ticket = $this->makeTicket();

        $response = $this->postJson('/api/tickets/'.$ticket->id.'/claim', [
            'version' => $ticket->version,
        ], $this->authHeaders($this->staff))
            ->assertOk()
            ->assertJsonPath('ticket.assigned_to', $this->staff->id)
            ->assertJsonPath('ticket.version', 2);

        $this->assertSame(2, $response->json('ticket.version'));
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_CLAIMED,
            'user_id' => $this->staff->id,
            'version' => 2,
        ]);

        $this->postJson('/api/tickets/'.$ticket->id.'/claim', [
            'version' => 2,
        ], $this->authHeaders($this->otherStaff))->assertForbidden();
    }

    public function test_admin_can_assign_and_move_with_optimistic_locking(): void
    {
        $ticket = $this->makeTicket();

        $this->patchJson('/api/tickets/'.$ticket->id.'/assign', [
            'version' => $ticket->version,
            'assigned_to' => $this->staff->id,
        ], $this->authHeaders($this->staff))->assertForbidden();

        $this->patchJson('/api/tickets/'.$ticket->id.'/assign', [
            'version' => $ticket->version,
            'assigned_to' => $this->staff->id,
        ], $this->authHeaders($this->admin))
            ->assertOk()
            ->assertJsonPath('ticket.assigned_to', $this->staff->id)
            ->assertJsonPath('ticket.version', 2);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_ASSIGNED,
            'user_id' => $this->admin->id,
            'version' => 2,
        ]);

        $this->patchJson('/api/tickets/'.$ticket->id.'/assign', [
            'version' => 1,
            'assigned_to' => $this->staff->id,
        ], $this->authHeaders($this->admin))
            ->assertConflict()
            ->assertJsonPath('code', 'STALE_TICKET_VERSION')
            ->assertJsonPath('latest_ticket.version', 2);

        $this->patchJson('/api/tickets/'.$ticket->id.'/move', [
            'version' => 2,
            'service_unit_id' => $this->akademik->id,
        ], $this->authHeaders($this->admin))
            ->assertOk()
            ->assertJsonPath('ticket.service_unit_id', $this->akademik->id)
            ->assertJsonPath('ticket.version', 3)
            ->assertJsonPath('ticket.assigned_to', null);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_MOVED,
            'version' => 3,
        ]);
    }

    public function test_internal_comment_is_only_for_handlers(): void
    {
        $ticket = $this->makeTicket();

        $this->postJson('/api/tickets/'.$ticket->id.'/comments', [
            'body' => 'Catatan dari pelapor.',
            'is_internal' => true,
        ], $this->authHeaders($this->owner))->assertForbidden();

        $this->postJson('/api/tickets/'.$ticket->id.'/comments', [
            'body' => 'Catatan internal teknisi.',
            'is_internal' => true,
        ], $this->authHeaders($this->staff))
            ->assertCreated()
            ->assertJsonPath('data.is_internal', true);

        $this->postJson('/api/tickets/'.$ticket->id.'/comments', [
            'body' => 'Tanggapan untuk pelapor.',
        ], $this->authHeaders($this->owner))
            ->assertCreated()
            ->assertJsonPath('data.is_internal', false);
    }

    public function test_histories_hide_handler_actions_from_reporter(): void
    {
        $ticket = $this->makeTicket();

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_CREATED,
            'to_status' => 'open',
            'version' => 1,
        ]);

        $this->postJson('/api/tickets/'.$ticket->id.'/claim', [
            'version' => $ticket->version,
        ], $this->authHeaders($this->staff))->assertOk();

        $ownerHistories = $this->getJson('/api/tickets/'.$ticket->id.'/histories', $this->authHeaders($this->owner))
            ->assertOk()
            ->json();

        $this->assertSame(['created'], array_column($ownerHistories['data'], 'action'));
        $this->assertArrayNotHasKey('ip_address', $ownerHistories['data'][0]);

        $adminHistories = $this->getJson('/api/tickets/'.$ticket->id.'/histories', $this->authHeaders($this->admin))
            ->assertOk()
            ->json();

        $this->assertContains('claimed', array_column($adminHistories['data'], 'action'));
        $this->assertArrayHasKey('ip_address', $adminHistories['data'][0]);
    }

    public function test_missing_ticket_returns_json_404(): void
    {
        $this->getJson('/api/tickets/999999', $this->authHeaders($this->admin))
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(User $user): array
    {
        // RequestGuard menyimpan user pertama di memory; reset supaya token
        // berikutnya benar-benar dipakai saat berganti teknisi dalam satu tes.
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api-test')->plainTextToken];
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'complaint',
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan lewat API',
            'description' => 'Deskripsi laporan yang dibuat melalui endpoint API.',
            'priority' => 'medium',
        ], $overrides);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan API',
            'description' => 'Deskripsi laporan API.',
            'priority' => 'medium',
            'status' => 'open',
        ], $overrides));
    }
}

<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private ServiceUnit $akademik;

    private User $user;

    private User $otherUser;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = ServiceUnit::create(['name' => 'IT']);
        $this->akademik = ServiceUnit::create(['name' => 'Akademik']);

        $this->user = User::factory()->create(['role' => 'user']);
        $this->otherUser = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->it->id,
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_view_any_ticket(): void
    {
        $ticket = $this->makeTicket('HD-20261101-0001', [
            'user_id' => $this->otherUser->id,
            'service_unit_id' => $this->akademik->id,
        ]);

        $this->assertTrue(Gate::forUser($this->admin)->allows('view', $ticket));
    }

    public function test_user_cannot_view_other_users_ticket(): void
    {
        $ticket = $this->makeTicket('HD-20261101-0002', [
            'user_id' => $this->otherUser->id,
        ]);

        $this->assertTrue(Gate::forUser($this->user)->denies('view', $ticket));
        $this->assertTrue(Gate::forUser($this->user)->allows('view', $this->makeTicket('HD-20261101-0003')));
    }

    public function test_staff_can_only_view_tickets_in_their_unit(): void
    {
        $inUnit = $this->makeTicket('HD-20261101-0004', ['service_unit_id' => $this->it->id]);
        $outsideUnit = $this->makeTicket('HD-20261101-0005', ['service_unit_id' => $this->akademik->id]);

        $this->assertTrue(Gate::forUser($this->staff)->allows('view', $inUnit));
        $this->assertTrue(Gate::forUser($this->staff)->denies('view', $outsideUnit));
    }

    public function test_only_reporter_role_can_create_ticket(): void
    {
        $this->assertTrue(Gate::forUser($this->user)->allows('create', Ticket::class));
        $this->assertTrue(Gate::forUser($this->staff)->denies('create', Ticket::class));
        $this->assertTrue(Gate::forUser($this->admin)->denies('create', Ticket::class));
    }

    public function test_only_admin_can_assign_and_move_ticket(): void
    {
        $ticket = $this->makeTicket('HD-20261101-0006');

        $this->assertTrue(Gate::forUser($this->admin)->allows('assign', $ticket));
        $this->assertTrue(Gate::forUser($this->admin)->allows('move', $ticket));
        $this->assertTrue(Gate::forUser($this->staff)->denies('assign', $ticket));
        $this->assertTrue(Gate::forUser($this->staff)->denies('move', $ticket));
    }

    public function test_user_cannot_change_status_but_staff_can(): void
    {
        $ticket = $this->makeTicket('HD-20261101-0007');

        $this->assertTrue(Gate::forUser($this->user)->denies('changeStatus', $ticket));
        $this->assertTrue(Gate::forUser($this->staff)->allows('changeStatus', $ticket));
    }

    public function test_rating_only_once_by_owner_after_resolved(): void
    {
        $resolved = $this->makeTicket('HD-20261101-0008', ['status' => 'resolved']);
        $open = $this->makeTicket('HD-20261101-0009', ['status' => 'open']);
        $otherTicket = $this->makeTicket('HD-20261101-0010', [
            'user_id' => $this->otherUser->id,
            'status' => 'resolved',
        ]);

        $this->assertTrue(Gate::forUser($this->user)->allows('rate', $resolved));
        $this->assertTrue(Gate::forUser($this->user)->denies('rate', $open));
        $this->assertTrue(Gate::forUser($this->user)->denies('rate', $otherTicket));

        $resolved->rating = 5;
        $this->assertTrue(Gate::forUser($this->user)->denies('rate', $resolved));
    }

    public function test_closed_ticket_cannot_be_commented(): void
    {
        $closed = $this->makeTicket('HD-20261101-0011', ['status' => 'closed']);
        $open = $this->makeTicket('HD-20261101-0012', ['status' => 'open']);

        $this->assertTrue(Gate::forUser($this->user)->denies('comment', $closed));
        $this->assertTrue(Gate::forUser($this->staff)->denies('comment', $closed));
        $this->assertTrue(Gate::forUser($this->user)->allows('comment', $open));
    }

    public function test_role_middleware_blocks_wrong_role(): void
    {
        Route::middleware(['auth', 'role:admin'])
            ->get('/__role_middleware_test', fn () => 'akses diberikan');

        $this->get('/__role_middleware_test')->assertRedirect(route('login'));

        $this->actingAs($this->user)
            ->get('/__role_middleware_test')
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get('/__role_middleware_test')
            ->assertOk()
            ->assertSee('akses diberikan');
    }

    private function makeTicket(string $number, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => $number,
            'tracking_code' => strtoupper(substr(md5($number), 0, 8)),
            'type' => 'complaint',
            'user_id' => $this->user->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan tes',
            'description' => 'Deskripsi laporan tes.',
        ], $overrides));
    }
}

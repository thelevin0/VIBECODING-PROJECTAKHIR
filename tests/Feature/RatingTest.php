<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private User $owner;

    private User $otherUser;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->owner = User::factory()->create(['role' => 'user']);
        $this->otherUser = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->it->id,
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_owner_can_rate_resolved_ticket_once_and_see_result(): void
    {
        $ticket = $this->makeTicket(['status' => 'resolved']);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Beri Penilaian');

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), [
                'rating' => 4,
                'feedback' => 'Pelayanan cepat dan ramah.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'rating' => 4,
            'feedback' => 'Pelayanan cepat dan ramah.',
        ]);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('4/5')
            ->assertSee('Pelayanan cepat dan ramah.')
            ->assertDontSee('Beri Penilaian');
    }

    public function test_only_owner_can_rate_and_only_when_resolved_and_not_rated(): void
    {
        $resolved = $this->makeTicket(['status' => 'resolved']);
        $open = $this->makeTicket(['status' => 'open']);
        $otherTicket = $this->makeTicket([
            'user_id' => $this->otherUser->id,
            'status' => 'resolved',
        ]);
        $rated = $this->makeTicket(['status' => 'resolved', 'rating' => 5]);

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $open), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($this->otherUser)
            ->post(route('tickets.rate', $resolved), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('tickets.rate', $resolved), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('tickets.rate', $resolved), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $rated), ['rating' => 1])
            ->assertForbidden();

        $this->assertNull($resolved->fresh()->rating);
        $this->assertSame(5, $rated->fresh()->rating);
        $this->assertNull($otherTicket->fresh()->rating);
    }

    public function test_closed_ticket_cannot_be_rated(): void
    {
        $ticket = $this->makeTicket(['status' => 'closed']);

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), ['rating' => 5])
            ->assertForbidden();
    }

    public function test_rating_and_feedback_are_validated(): void
    {
        $ticket = $this->makeTicket(['status' => 'resolved']);

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), ['rating' => 6])
            ->assertSessionHasErrors('rating');

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), [])
            ->assertSessionHasErrors('rating');

        $this->actingAs($this->owner)
            ->post(route('tickets.rate', $ticket), [
                'rating' => 3,
                'feedback' => str_repeat('a', 1001),
            ])
            ->assertSessionHasErrors('feedback');

        $this->assertNull($ticket->fresh()->rating);
    }

    public function test_rating_is_visible_on_admin_detail_and_list(): void
    {
        $ticket = $this->makeTicket([
            'status' => 'resolved',
            'rating' => 5,
            'feedback' => 'Sangat membantu.',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Penilaian Pelapor')
            ->assertSee('5/5')
            ->assertSee('Sangat membantu.')
            ->assertDontSee('Kirim Penilaian');

        $this->actingAs($this->staff)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Penilaian Pelapor')
            ->assertSee('5/5');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('5/5')
            ->assertSee('Rating');
    }

    public function test_rating_requires_login(): void
    {
        $ticket = $this->makeTicket(['status' => 'resolved']);

        $this->post(route('tickets.rate', $ticket), ['rating' => 5])
            ->assertRedirect(route('login'));
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan penilaian',
            'description' => 'Deskripsi laporan penilaian.',
            'status' => 'open',
        ], $overrides));
    }
}

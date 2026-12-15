<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketCommentTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private ServiceUnit $akademik;

    private Category $category;

    private User $owner;

    private User $staff;

    private User $otherStaff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->it = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->akademik = ServiceUnit::create(['name' => 'Akademik']);
        $this->category = Category::create(['name' => 'Kendala Login']);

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

    public function test_owner_can_comment_and_timeline_is_displayed(): void
    {
        $ticket = $this->makeTicket();
        $this->addHistory($ticket, null, 'open', 'Laporan dibuat.');

        $this->actingAs($this->owner)
            ->post(route('comments.store', $ticket), ['body' => 'Saya masih mengalami kendala ini.'])
            ->assertRedirect();

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->owner->id,
            'body' => 'Saya masih mengalami kendala ini.',
            'is_internal' => false,
        ]);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Saya masih mengalami kendala ini.')
            ->assertSee('Timeline Penanganan')
            ->assertSee('Laporan dibuat.');
    }

    public function test_internal_note_is_hidden_from_reporter_and_visible_to_staff_and_admin(): void
    {
        $ticket = $this->makeTicket();
        $secret = 'CATATAN_INTERNAL_JANGAN_DILIHAT_PELAPOR';

        $this->actingAs($this->staff)
            ->post(route('comments.store', $ticket), [
                'body' => $secret,
                'is_internal' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'body' => $secret,
            'is_internal' => true,
        ]);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee($secret)
            ->assertDontSee('Catatan Internal');

        $this->actingAs($this->staff)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($secret)
            ->assertSee('Catatan Internal');

        $this->actingAs($this->admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($secret)
            ->assertSee('Catatan Internal');
    }

    public function test_reporter_cannot_post_internal_note(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->owner)
            ->post(route('comments.store', $ticket), [
                'body' => 'Saya mencoba menyamar sebagai staff.',
                'is_internal' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_comments', 0);
    }

    public function test_closed_ticket_cannot_be_commented(): void
    {
        $ticket = $this->makeTicket(['status' => 'closed']);

        $this->actingAs($this->owner)
            ->post(route('comments.store', $ticket), ['body' => 'Balasan terakhir'])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->post(route('comments.store', $ticket), ['body' => 'Balasan staff'])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_comments', 0);

        $this->actingAs($this->owner)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Laporan sudah ditutup dan tidak dapat dibalas lagi.');
    }

    public function test_staff_from_another_unit_cannot_comment(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->otherStaff)
            ->post(route('comments.store', $ticket), ['body' => 'Ikut campur unit lain'])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_comments', 0);
    }

    public function test_comment_body_is_validated(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->owner)
            ->post(route('comments.store', $ticket), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('ticket_comments', 0);
    }

    public function test_ticket_creation_always_records_initial_history(): void
    {
        $payload = [
            'type' => 'complaint',
            'service_unit_id' => $this->it->id,
            'category_id' => $this->category->id,
            'title' => 'Laporan catalog history',
            'description' => 'Deskripsi laporan untuk menguji riwayat awal.',
            'priority' => 'medium',
        ];

        $this->actingAs($this->owner)->post(route('tickets.store'), $payload)->assertRedirect();
        $this->post(route('anonymous.store'), $payload)->assertRedirect();

        $this->assertDatabaseCount('tickets', 2);
        $this->assertDatabaseCount('ticket_histories', 2);

        foreach (Ticket::all() as $ticket) {
            $this->assertDatabaseHas('ticket_histories', [
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => 'open',
                'note' => 'Laporan dibuat.',
            ]);
        }
    }

    public function test_public_track_page_never_shows_internal_note(): void
    {
        $ticket = $this->makeTicket();
        $secret = 'RAHASIA_TRACK_INTERNAL';

        $this->actingAs($this->staff)
            ->post(route('comments.store', $ticket), [
                'body' => $secret,
                'is_internal' => '1',
            ])
            ->assertRedirect();

        $this->post(route('track.show'), [
            'ticket_number' => $ticket->ticket_number,
            'tracking_code' => $ticket->tracking_code,
        ])
            ->assertOk()
            ->assertDontSee($secret);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(4)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'category_id' => $this->category->id,
            'title' => 'Laporan untuk komentar',
            'description' => 'Deskripsi laporan untuk komentar.',
            'priority' => 'medium',
            'status' => 'open',
        ], $overrides));
    }

    private function addHistory(Ticket $ticket, ?string $from, string $to, string $note): void
    {
        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}

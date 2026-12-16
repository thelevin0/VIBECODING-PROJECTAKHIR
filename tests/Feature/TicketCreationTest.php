<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketCreationTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $unit;

    private Category $category;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = ServiceUnit::create(['name' => 'Akademik']);
        $this->category = Category::create(['name' => 'KRS']);
        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_guest_cannot_open_create_form(): void
    {
        $this->get(route('tickets.create'))->assertRedirect(route('login'));
    }

    public function test_user_can_open_create_form_with_units_and_categories(): void
    {
        $this->actingAs($this->user)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Akademik')
            ->assertSee('KRS');
    }

    public function test_user_sees_create_report_menu_and_button(): void
    {
        $this->actingAs($this->user)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Buat Laporan');
    }

    public function test_staff_cannot_open_or_submit_create_report_form(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => $this->unit->id,
        ]);

        $this->actingAs($staff)->get(route('tickets.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('tickets.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('tickets', 0);

        $this->actingAs($staff)
            ->get(route('tickets.index'))
            ->assertRedirect(route('admin.tickets.index'));

        $this->actingAs($staff)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertDontSee('Laporan Saya')
            ->assertDontSee('Buat Laporan');
    }

    public function test_admin_cannot_open_or_submit_create_report_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('tickets.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('tickets.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('tickets', 0);

        $this->actingAs($admin)
            ->get(route('tickets.index'))
            ->assertRedirect(route('admin.tickets.index'));

        $this->actingAs($admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertDontSee('Laporan Saya')
            ->assertDontSee('Buat Laporan');
    }

    public function test_user_can_create_ticket_with_generated_number_tracking_code_and_attachment(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->user)->post(route('tickets.store'), $this->payload([
            'attachments' => [
                UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ],
        ]));

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertMatchesRegularExpression('/^HD-\d{8}-0001$/', $ticket->ticket_number);
        $this->assertSame(8, strlen($ticket->tracking_code));
        $this->assertSame($this->user->id, $ticket->user_id);
        $this->assertFalse($ticket->is_anonymous);
        $this->assertSame('open', $ticket->status);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => null,
            'to_status' => 'open',
        ]);

        $attachment = $ticket->attachments->first();
        $this->assertNotNull($attachment);
        $this->assertSame('bukti.pdf', $attachment->original_name);
        Storage::disk('public')->assertExists($attachment->file_path);
    }

    public function test_anonymous_option_does_not_store_reporter_identity(): void
    {
        $response = $this->actingAs($this->user)->post(route('tickets.store'), $this->payload([
            'is_anonymous' => '1',
        ]));

        $ticket = Ticket::firstOrFail();
        $this->assertTrue($ticket->is_anonymous);
        $this->assertNull($ticket->user_id);
        $response->assertRedirect(route('tickets.created'));
        $response->assertSessionHas('ticket_number', $ticket->ticket_number);
        $response->assertSessionHas('tracking_code', $ticket->tracking_code);
    }

    public function test_validation_rejects_missing_title_and_oversized_attachment(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)
            ->post(route('tickets.store'), $this->payload([
                'title' => '',
                'attachments' => [UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf')],
            ]))
            ->assertSessionHasErrors(['title', 'attachments.0']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_index_only_shows_own_tickets_and_supports_filter(): void
    {
        $this->createTicket(['title' => 'Laporan Milik Saya', 'type' => 'complaint']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $this->createTicket([
            'user_id' => $otherUser->id,
            'title' => 'Laporan Orang Lain',
            'type' => 'suggestion',
        ]);

        $this->actingAs($this->user)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Laporan Milik Saya')
            ->assertDontSee('Laporan Orang Lain');

        $this->actingAs($this->user)
            ->get(route('tickets.index', ['type' => 'suggestion']))
            ->assertDontSee('Laporan Milik Saya');
    }

    public function test_user_cannot_open_other_users_ticket(): void
    {
        $otherUser = User::factory()->create(['role' => 'user']);
        $ticket = $this->createTicket(['user_id' => $otherUser->id]);

        $this->actingAs($this->user)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'complaint',
            'service_unit_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'title' => 'KRS gagal disimpan',
            'description' => 'Saya sudah mencoba dua browser tetapi tombol simpan tidak merespons.',
            'priority' => 'high',
            'incident_date' => now()->toDateString(),
        ], $overrides);
    }

    private function createTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-TEST-'.Str::upper(Str::random(6)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->user->id,
            'service_unit_id' => $this->unit->id,
            'title' => 'Laporan contoh',
            'description' => 'Deskripsi laporan contoh.',
        ], $overrides));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnonymousReportAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $unit;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->category = Category::create(['name' => 'Kendala Login']);
    }

    public function test_guest_can_open_anonymous_form(): void
    {
        $this->get(route('anonymous.create'))
            ->assertOk()
            ->assertSee('Kirim Pengaduan Anonim')
            ->assertSee('Sistem Informasi / IT');
    }

    public function test_guest_can_submit_anonymous_report_with_optional_contact(): void
    {
        $response = $this->post(route('anonymous.store'), $this->payload([
            'contact_name' => 'Sahabat Anonim',
            'contact_email' => 'anonim@example.com',
        ]));

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('anonymous.created'));
        $response->assertSessionHas('ticket_number', $ticket->ticket_number);
        $response->assertSessionHas('tracking_code', $ticket->tracking_code);

        $this->assertTrue($ticket->is_anonymous);
        $this->assertNull($ticket->user_id);
        $this->assertSame('Sahabat Anonim', $ticket->reporter_name);
        $this->assertSame('anonim@example.com', $ticket->reporter_email);
        $this->assertSame('open', $ticket->status);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => null,
            'to_status' => 'open',
        ]);
    }

    public function test_codes_are_shown_only_once(): void
    {
        $this->post(route('anonymous.store'), $this->payload());
        $ticket = Ticket::firstOrFail();

        $this->get(route('anonymous.created'))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee($ticket->tracking_code);

        $this->get(route('anonymous.created'))->assertRedirect(route('anonymous.create'));
    }

    public function test_anonymous_form_validates_input_and_attachment(): void
    {
        Storage::fake('public');

        $this->post(route('anonymous.store'), $this->payload([
            'title' => '',
            'contact_email' => 'bukan-email',
            'attachments' => [UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf')],
        ]))->assertSessionHasErrors(['title', 'contact_email', 'attachments.0']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_guest_can_open_track_form(): void
    {
        $this->get(route('track'))
            ->assertOk()
            ->assertSee('Lacak Pengaduan');
    }

    public function test_track_shows_status_response_and_timeline_without_internal_notes_or_identity(): void
    {
        $ticket = $this->makeTicket([
            'status' => 'resolved',
            'official_response' => 'Tanggapan resmi: akun sudah dipulihkan.',
            'is_anonymous' => true,
            'reporter_name' => 'Nama Yang Disembunyikan',
            'reporter_email' => 'rahasia@example.com',
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => null,
            'to_status' => 'open',
            'note' => 'Laporan dibuat.',
        ]);
        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => 'open',
            'to_status' => 'resolved',
            'note' => 'Tanggapan resmi: akun sudah dipulihkan.',
        ]);
        $staff = User::factory()->create(['role' => 'staff']);
        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $staff->id,
            'body' => 'CATATAN_INTERNAL_JANGAN_TAMPIL',
            'is_internal' => true,
        ]);

        $this->post(route('track.show'), [
            'ticket_number' => $ticket->ticket_number,
            'tracking_code' => $ticket->tracking_code,
        ])
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('Tanggapan resmi: akun sudah dipulihkan.')
            ->assertSee('Timeline Penanganan')
            ->assertSee('Laporan dibuat.')
            ->assertDontSee('CATATAN_INTERNAL_JANGAN_TAMPIL')
            ->assertDontSee('Nama Yang Disembunyikan')
            ->assertDontSee('rahasia@example.com');
    }

    public function test_track_accepts_lowercase_input(): void
    {
        $ticket = $this->makeTicket();

        $this->post(route('track.show'), [
            'ticket_number' => strtolower($ticket->ticket_number),
            'tracking_code' => strtolower($ticket->tracking_code),
        ])->assertOk()->assertSee($ticket->title);
    }

    public function test_track_rejects_wrong_code(): void
    {
        $ticket = $this->makeTicket();

        $this->from(route('track'))
            ->post(route('track.show'), [
                'ticket_number' => $ticket->ticket_number,
                'tracking_code' => 'ZZZZZZZZ',
            ])
            ->assertRedirect(route('track'))
            ->assertSessionHasErrors('ticket_number');
    }

    public function test_track_is_rate_limited(): void
    {
        $payload = ['ticket_number' => 'HD-20261119-0001', 'tracking_code' => 'ABCDEFGH'];

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('track.show'), $payload)->assertStatus(302);
        }

        $this->post(route('track.show'), $payload)->assertStatus(429);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'help_request',
            'service_unit_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'title' => 'Tidak bisa login ke email kampus',
            'description' => 'Password sudah benar tetapi tetap ditolak saat login.',
            'priority' => 'high',
            'incident_date' => now()->toDateString(),
        ], $overrides);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-0099',
            'tracking_code' => 'AB12CD34',
            'type' => 'help_request',
            'service_unit_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'title' => 'Laporan untuk dilacak',
            'description' => 'Deskripsi laporan untuk dilacak.',
            'priority' => 'high',
            'status' => 'in_progress',
        ], $overrides));
    }
}

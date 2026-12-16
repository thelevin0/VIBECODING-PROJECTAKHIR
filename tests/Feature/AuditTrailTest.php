<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableAuditException;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\TicketCreationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * P0-4: jejak audit lengkap, append-only, dan tidak bocor ke pelapor.
 */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ServiceUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_status_history_records_action_actor_version_and_ip(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->admin)
            ->patch(route('admin.tickets.status', $ticket), [
                'status' => 'in_progress',
                'version' => $ticket->version,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_STATUS_CHANGED,
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'version' => 2,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_anonymous_report_leaves_no_identity_in_audit(): void
    {
        $ticket = app(TicketCreationService::class)->create([
            'type' => 'complaint',
            'service_unit_id' => $this->unit->id,
            'title' => 'Laporan anonim',
            'description' => 'Deskripsi laporan anonim.',
            'is_anonymous' => true,
            'reporter_name' => 'Nama Samaran',
            'reporter_email' => 'samaran@example.com',
        ], $this->admin);

        $history = $ticket->histories()->firstOrFail();

        $this->assertSame(TicketHistory::ACTION_CREATED, $history->action);
        $this->assertSame(1, $history->version);
        $this->assertNull($history->user_id);
        $this->assertNull($history->actor_name);
    }

    public function test_audit_row_cannot_be_updated(): void
    {
        $history = TicketHistory::create([
            'ticket_id' => $this->makeTicket()->id,
            'action' => TicketHistory::ACTION_CREATED,
            'to_status' => 'open',
            'version' => 1,
        ]);

        $history->note = 'catatan baru';

        try {
            $history->save();
            $this->fail('Riwayat audit seharusnya tidak bisa diubah.');
        } catch (ImmutableAuditException) {
            $this->assertTrue(true);
        }
    }

    public function test_audit_row_cannot_be_deleted_even_with_eloquent(): void
    {
        $history = TicketHistory::create([
            'ticket_id' => $this->makeTicket()->id,
            'action' => TicketHistory::ACTION_CREATED,
            'to_status' => 'open',
            'version' => 1,
        ]);

        try {
            $history->delete();
            $this->fail('Riwayat audit seharusnya tidak bisa dihapus.');
        } catch (ImmutableAuditException) {
            $this->assertDatabaseHas('ticket_histories', ['id' => $history->id]);
        }
    }

    public function test_query_builder_cannot_update_or_delete_audit_rows(): void
    {
        $history = TicketHistory::create([
            'ticket_id' => $this->makeTicket()->id,
            'action' => TicketHistory::ACTION_CREATED,
            'to_status' => 'open',
            'version' => 1,
        ]);

        try {
            TicketHistory::query()->update(['note' => 'diubah lewat query builder']);
            $this->fail('Query builder seharusnya tidak bisa mengubah riwayat audit.');
        } catch (ImmutableAuditException) {
            $this->assertDatabaseHas('ticket_histories', [
                'id' => $history->id,
                'note' => null,
            ]);
        }

        try {
            TicketHistory::query()->delete();
            $this->fail('Query builder seharusnya tidak bisa menghapus riwayat audit.');
        } catch (ImmutableAuditException) {
            $this->assertDatabaseHas('ticket_histories', ['id' => $history->id]);
        }
    }

    public function test_ticket_cannot_be_deleted_while_its_audit_rows_exist(): void
    {
        $ticket = $this->makeTicket();

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'action' => TicketHistory::ACTION_CREATED,
            'to_status' => 'open',
            'version' => 1,
        ]);

        try {
            // Query builder sengaja dipakai untuk menguji pembatasan DB, bukan event model.
            DB::table('tickets')->where('id', $ticket->id)->delete();
            $this->fail('Tiket yang punya riwayat audit seharusnya tidak bisa dihapus.');
        } catch (QueryException) {
            $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
            $this->assertDatabaseHas('ticket_histories', ['ticket_id' => $ticket->id]);
        }
    }

    private function makeTicket(): Ticket
    {
        return Ticket::create([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->admin->id,
            'service_unit_id' => $this->unit->id,
            'title' => 'Laporan untuk audit',
            'description' => 'Deskripsi laporan untuk audit.',
            'priority' => 'medium',
            'status' => 'open',
        ]);
    }
}

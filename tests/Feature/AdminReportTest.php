<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private ServiceUnit $it;

    private ServiceUnit $akademik;

    private User $staff;

    private User $admin;

    private User $owner;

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
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_reports_are_restricted_to_admin_and_show_charts(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));

        $this->actingAs($this->staff)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Laporan Rekap Pengaduan')
            ->assertSee('chart-months')
            ->assertSee('chart-units')
            ->assertSee('chart-types')
            ->assertSee('cdn.jsdelivr.net/npm/chart.js');
    }

    public function test_report_summarizes_units_types_months_resolution_time_and_rating(): void
    {
        $this->createDataset();

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('total', 4)
            ->assertViewHas('resolvedCount', 3)
            ->assertViewHas('ratedCount', 3)
            ->assertViewHas('averageResolutionHours', 20.0)
            ->assertViewHas('averageRating', 4.0)
            ->assertViewHas('typeCounts', fn ($counts) => (int) $counts->get('complaint') === 2
                && (int) $counts->get('suggestion') === 1
                && (int) $counts->get('help_request') === 1)
            ->assertViewHas('months', fn ($months) => $months->pluck('month')->all() === ['2026-01', '2026-02', '2026-03']
                && $months->pluck('total')->all() === [1, 2, 1])
            ->assertViewHas('units', fn ($units) => (int) $units->firstWhere('name', 'Sistem Informasi / IT')->tickets_count === 3
                && (int) $units->firstWhere('name', 'Akademik')->tickets_count === 1)
            ->assertSee('01/2026')
            ->assertSee('02/2026')
            ->assertSee('03/2026')
            ->assertSee('20')
            ->assertSee('4.00');
    }

    public function test_date_range_filter_limits_all_sections(): void
    {
        $this->createDataset();

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
            ->assertOk()
            ->assertViewHas('from', '2026-02-01')
            ->assertViewHas('to', '2026-02-28')
            ->assertViewHas('total', 2)
            ->assertViewHas('months', fn ($months) => $months->pluck('month')->all() === ['2026-02']
                && $months->pluck('total')->all() === [2])
            ->assertViewHas('units', fn ($units) => (int) $units->firstWhere('name', 'Sistem Informasi / IT')->tickets_count === 1
                && (int) $units->firstWhere('name', 'Akademik')->tickets_count === 1)
            ->assertViewHas('typeCounts', fn ($counts) => (int) $counts->get('suggestion') === 1
                && (int) $counts->get('complaint') === 1
                && (int) $counts->get('help_request') === 0)
            ->assertSee('02/2026')
            ->assertDontSee('01/2026')
            ->assertDontSee('03/2026');
    }

    public function test_date_range_filter_is_validated(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => 'bukan-tanggal']))
            ->assertSessionHasErrors('from');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => '2026-03-01', 'to' => '2026-02-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_empty_report_shows_placeholders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('total', 0)
            ->assertViewHas('averageResolutionHours', null)
            ->assertViewHas('averageRating', null)
            ->assertSee('Belum ada laporan.');
    }

    private function createDataset(): void
    {
        $january = $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'type' => 'complaint',
            'rating' => 5,
        ]);
        $this->setDates($january, '2026-01-10 08:00:00', '2026-01-11 08:00:00');

        $februaryIt = $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'type' => 'suggestion',
            'rating' => 3,
        ]);
        $this->setDates($februaryIt, '2026-02-05 08:00:00', '2026-02-05 20:00:00');

        $februaryAkademik = $this->makeTicket([
            'service_unit_id' => $this->akademik->id,
            'type' => 'complaint',
            'status' => 'open',
        ]);
        $this->setDates($februaryAkademik, '2026-02-20 08:00:00');

        $march = $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'type' => 'help_request',
            'rating' => 4,
        ]);
        $this->setDates($march, '2026-03-01 08:00:00', '2026-03-02 08:00:00');
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan rekap',
            'description' => 'Deskripsi laporan rekap.',
            'status' => 'resolved',
        ], $overrides));
    }

    private function setDates(Ticket $ticket, string $createdAt, ?string $resolvedAt = null): void
    {
        DB::table('tickets')->where('id', $ticket->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
            'resolved_at' => $resolvedAt,
        ]);
    }
}

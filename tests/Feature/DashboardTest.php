<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_user_dashboard_only_summarizes_their_own_tickets(): void
    {
        $this->makeTicket([
            'user_id' => $this->owner->id,
            'status' => 'open',
            'title' => 'LAPORAN_SAYA_SATU',
        ]);
        $this->makeTicket([
            'user_id' => $this->owner->id,
            'status' => 'resolved',
            'title' => 'LAPORAN_SAYA_DUA',
        ]);
        $this->makeTicket([
            'user_id' => $this->otherUser->id,
            'status' => 'open',
            'title' => 'LAPORAN_ORANG_LAIN',
        ]);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Saya')
            ->assertSee('LAPORAN_SAYA_SATU')
            ->assertSee('LAPORAN_SAYA_DUA')
            ->assertDontSee('LAPORAN_ORANG_LAIN')
            ->assertViewHas('total', 2)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts->get('open') === 1
                && (int) $counts->get('resolved') === 1)
            ->assertViewHas('unitCounts', fn ($units) => $units->isEmpty());
    }

    public function test_staff_dashboard_only_summarizes_tickets_in_their_unit(): void
    {
        $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'status' => 'open',
            'title' => 'TIKET_UNIT_IT',
        ]);
        $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'status' => 'in_progress',
            'title' => 'TIKET_UNIT_IT_DUA',
        ]);
        $this->makeTicket([
            'service_unit_id' => $this->akademik->id,
            'status' => 'open',
            'title' => 'TIKET_UNIT_AKADEMIK',
        ]);

        $this->actingAs($this->staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Teknisi')
            ->assertSee('TIKET_UNIT_IT')
            ->assertSee('TIKET_UNIT_IT_DUA')
            ->assertDontSee('TIKET_UNIT_AKADEMIK')
            ->assertDontSee('Laporan per Jenis')
            ->assertDontSee('Laporan per Unit')
            ->assertViewHas('total', 2)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts->get('open') === 1
                && (int) $counts->get('in_progress') === 1);
    }

    public function test_admin_dashboard_shows_status_type_and_unit_summaries(): void
    {
        $this->makeTicket([
            'service_unit_id' => $this->it->id,
            'type' => 'complaint',
            'status' => 'resolved',
            'title' => 'ADMIN_TIKET_IT',
        ]);
        $this->makeTicket([
            'service_unit_id' => $this->akademik->id,
            'type' => 'suggestion',
            'status' => 'rejected',
            'title' => 'ADMIN_TIKET_AKADEMIK',
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Laporan per Jenis')
            ->assertSee('Laporan per Unit')
            ->assertSee('Sistem Informasi / IT')
            ->assertSee('Akademik')
            ->assertSee('ADMIN_TIKET_IT')
            ->assertSee('ADMIN_TIKET_AKADEMIK')
            ->assertViewHas('total', 2)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts->get('resolved') === 1
                && (int) $counts->get('rejected') === 1)
            ->assertViewHas('typeCounts', fn ($counts) => (int) $counts->get('complaint') === 1
                && (int) $counts->get('suggestion') === 1)
            ->assertViewHas('unitCounts', fn ($units) => $units->count() === 2);
    }

    public function test_admin_sidebar_is_only_shown_for_admin_and_can_be_toggled(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('admin-sidebar-desktop', false)
            ->assertSee('toggleSidebarCollapsed', false)
            ->assertSee('Laporan Rekap')
            ->assertDontSee('Laporan Saya');

        $this->actingAs($this->staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('admin-sidebar-desktop', false)
            ->assertDontSee('admin-sidebar"', false);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('admin-sidebar-desktop', false);
    }

    public function test_status_cards_use_colored_badges(): void
    {
        $this->makeTicket(['status' => 'open', 'title' => 'BADGE_TEST']);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('bg-yellow-100 text-yellow-800', false)
            ->assertSee('bg-green-100 text-green-800', false)
            ->assertSee('bg-red-100 text-red-800', false);
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $this->owner->id,
            'service_unit_id' => $this->it->id,
            'title' => 'Laporan dashboard',
            'description' => 'Deskripsi laporan dashboard.',
            'status' => 'open',
        ], $overrides));
    }
}

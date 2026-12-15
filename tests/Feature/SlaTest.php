<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketCreationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_each_priority_has_its_own_sla_deadline(): void
    {
        $this->assertSame(4, config('sla.hours.urgent'));
        $this->assertSame(8, config('sla.hours.high'));
        $this->assertSame(24, config('sla.hours.medium'));
        $this->assertSame(72, config('sla.hours.low'));
    }

    public function test_new_ticket_gets_due_at_automatically_from_priority(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 08:00:00'));

        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $user = User::factory()->create(['role' => 'user']);
        $creation = app(TicketCreationService::class);

        $urgent = $creation->create([
            'type' => 'complaint',
            'service_unit_id' => $unit->id,
            'title' => 'Laporan mendesak',
            'description' => 'Deskripsi laporan mendesak untuk pengujian SLA.',
            'priority' => 'urgent',
        ], $user);

        $medium = $creation->create([
            'type' => 'suggestion',
            'service_unit_id' => $unit->id,
            'title' => 'Laporan sedang',
            'description' => 'Deskripsi laporan sedang untuk pengujian SLA.',
            'priority' => 'medium',
        ], $user);

        $this->assertSame('2026-11-20 12:00:00', $urgent->due_at->toDateTimeString());
        $this->assertSame('2026-11-21 08:00:00', $medium->due_at->toDateTimeString());
    }

    public function test_overdue_only_applies_to_active_tickets_past_their_deadline(): void
    {
        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $owner = User::factory()->create(['role' => 'user']);

        $late = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_LATE',
            'due_at' => now()->subHour(),
            'status' => 'open',
        ]);
        $lateResolved = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_RESOLVED',
            'due_at' => now()->subHour(),
            'status' => 'resolved',
        ]);
        $future = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_FUTURE',
            'due_at' => now()->addHour(),
            'status' => 'in_progress',
        ]);
        $withoutDeadline = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_NULL',
            'due_at' => null,
            'status' => 'open',
        ]);

        $this->assertTrue($late->fresh()->isOverdue());
        $this->assertFalse($lateResolved->fresh()->isOverdue());
        $this->assertFalse($future->fresh()->isOverdue());
        $this->assertFalse($withoutDeadline->fresh()->isOverdue());

        $this->assertEqualsCanonicalizing(
            [$late->id],
            Ticket::overdue()->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$future->id],
            Ticket::dueSoon()->pluck('id')->all()
        );
    }

    public function test_staff_can_monitor_sla_but_user_cannot(): void
    {
        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $otherUnit = ServiceUnit::create(['name' => 'Akademik']);
        $owner = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->create(['role' => 'staff', 'service_unit_id' => $unit->id]);

        $late = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_TERLAMBAT_UNIK',
            'due_at' => now()->subHour(),
        ]);
        $lateOtherUnit = $this->makeTicket($otherUnit, $owner, [
            'title' => 'SLA_UNIT_LAIN_UNIK',
            'due_at' => now()->subHour(),
        ]);
        $soon = $this->makeTicket($unit, $owner, [
            'title' => 'SLA_SEGERA_UNIK',
            'due_at' => now()->addHours(2),
        ]);

        $this->actingAs($staff)
            ->get(route('admin.sla.index'))
            ->assertOk()
            ->assertSee('SLA_TERLAMBAT_UNIK')
            ->assertDontSee('SLA_UNIT_LAIN_UNIK')
            ->assertDontSee('SLA_SEGERA_UNIK')
            ->assertSee('Terlambat');

        $this->actingAs($staff)
            ->get(route('admin.sla.index', ['view' => 'soon']))
            ->assertOk()
            ->assertSee('SLA_SEGERA_UNIK')
            ->assertDontSee('SLA_TERLAMBAT_UNIK');

        $this->actingAs($owner)
            ->get(route('admin.sla.index'))
            ->assertForbidden();

        $this->assertNotSame($late->id, $lateOtherUnit->id);
    }

    public function test_api_exposes_sla_fields_and_supports_overdue_filter(): void
    {
        $unit = ServiceUnit::create(['name' => 'Sistem Informasi / IT']);
        $owner = User::factory()->create(['role' => 'user']);

        $late = $this->makeTicket($unit, $owner, [
            'due_at' => now()->subHour(),
            'status' => 'open',
        ]);
        $onTime = $this->makeTicket($unit, $owner, [
            'due_at' => now()->addDay(),
            'status' => 'open',
        ]);

        $this->getJson('/api/tickets/'.$late->id, $this->authHeaders($owner))
            ->assertOk()
            ->assertJsonPath('data.is_overdue', true)
            ->assertJsonStructure(['data' => ['due_at', 'is_overdue']]);

        $this->getJson('/api/tickets?overdue=1', $this->authHeaders($owner))
            ->assertOk()
            ->assertSee($late->ticket_number)
            ->assertDontSee($onTime->ticket_number);
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('sla-test')->plainTextToken];
    }

    private function makeTicket(ServiceUnit $unit, User $owner, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261120-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'user_id' => $owner->id,
            'service_unit_id' => $unit->id,
            'title' => 'Laporan SLA',
            'description' => 'Deskripsi laporan untuk pengujian SLA.',
            'priority' => 'medium',
            'status' => 'open',
        ], $overrides));
    }
}

<?php

namespace Tests\Feature;

use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_still_works_with_append_only_audit(): void
    {
        $this->seed();

        $this->assertDatabaseCount('tickets', 10);
        $this->assertDatabaseHas('ticket_histories', [
            'action' => TicketHistory::ACTION_STATUS_CHANGED,
            'version' => 1,
        ]);
    }

    public function test_seeder_provides_explicit_building_and_it_damage_taxonomy(): void
    {
        $this->seed();

        $this->assertDatabaseHas('service_units', ['name' => 'Gedung & Fasilitas']);
        $this->assertDatabaseHas('service_units', ['name' => 'Sistem Informasi / IT']);
        $this->assertDatabaseHas('categories', ['name' => 'Kerusakan Gedung & Fasilitas']);
        $this->assertDatabaseHas('categories', ['name' => 'Kerusakan IT & Jaringan']);

        $gedung = ServiceUnit::where('name', 'Gedung & Fasilitas')->firstOrFail();
        $it = ServiceUnit::where('name', 'Sistem Informasi / IT')->firstOrFail();

        $this->assertSame(1, Ticket::where('service_unit_id', $gedung->id)
            ->whereHas('category', fn ($query) => $query->where('name', 'Kerusakan Gedung & Fasilitas'))
            ->count());
        $this->assertSame(1, Ticket::where('service_unit_id', $it->id)
            ->whereHas('category', fn ($query) => $query->where('name', 'Kerusakan IT & Jaringan'))
            ->count());
    }
}

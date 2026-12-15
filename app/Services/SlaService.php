<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Satu sumber aturan SLA: batas waktu dihitung dari prioritas tiket.
 */
class SlaService
{
    public function dueAt(string $priority, ?Carbon $from = null): Carbon
    {
        $hours = (int) config('sla.hours.'.$priority, config('sla.hours.medium', 24));

        return ($from ?? now())->copy()->addHours($hours);
    }

    /**
     * @return array<string, int>
     */
    public function hours(): array
    {
        return array_map('intval', config('sla.hours', []));
    }
}

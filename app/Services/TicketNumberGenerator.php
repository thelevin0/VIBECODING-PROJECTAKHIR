<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketNumberGenerator
{
    /**
     * Bentuk nomor tiket: HD-YYYYMMDD-0001, urutan reset setiap hari.
     */
    public function generate(): string
    {
        $date = now()->format('Ymd');
        $prefix = "HD-{$date}-";

        return DB::transaction(function () use ($date, $prefix) {
            $last = Ticket::query()
                ->where('ticket_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('ticket_number')
                ->value('ticket_number');

            $next = $last ? (int) substr($last, -4) + 1 : 1;

            return sprintf('HD-%s-%04d', $date, $next);
        });
    }

    /**
     * Kode lacak 8 karakter acak, unik untuk semua laporan.
     */
    public function trackingCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Ticket::where('tracking_code', $code)->exists());

        return $code;
    }
}

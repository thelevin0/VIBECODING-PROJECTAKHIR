<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRatingRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;

class RatingController extends Controller
{
    /**
     * Hanya pelapor yang boleh menilai, sekali saja, saat status resolved.
     */
    public function store(StoreRatingRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('rate', $ticket);

        // Update bersyarat mengamankan kasus pengiriman ganda/race condition.
        $updated = Ticket::where('id', $ticket->id)
            ->whereNull('rating')
            ->update([
                'rating' => $request->validated('rating'),
                'feedback' => $request->validated('feedback'),
            ]);

        if (! $updated) {
            return back()->with('error', 'Penilaian untuk laporan ini sudah pernah dikirim.');
        }

        return back()->with('success', 'Terima kasih atas penilaian dan masukan Anda.');
    }
}

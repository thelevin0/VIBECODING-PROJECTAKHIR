<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        // Policy menolak tiket closed dan pihak yang tidak berhak.
        $this->authorize('comment', $ticket);

        $isInternal = $request->boolean('is_internal');

        if ($isInternal) {
            // Hanya staff unit terkait dan admin yang boleh membuat catatan internal.
            $this->authorize('manageInternalNotes', $ticket);
        }

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
            'is_internal' => $isInternal,
        ]);

        return back()->with('success', $isInternal
            ? 'Catatan internal berhasil disimpan.'
            : 'Komentar berhasil dikirim.');
    }
}

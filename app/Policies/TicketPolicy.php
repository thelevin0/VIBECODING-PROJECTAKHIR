<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Semua peran bisa membuka daftar; controller yang membatasi isinya.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * User hanya laporannya sendiri, staff hanya unitnya, admin semua.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStaff()) {
            return $ticket->service_unit_id === $user->service_unit_id;
        }

        return $ticket->user_id === $user->id;
    }

    /**
     * Pembuatan tiket hanya untuk role pelapor (`user`).
     */
    public function create(User $user): bool
    {
        return $user->role === 'user';
    }

    /**
     * User tidak mengubah laporan; hanya staff unitnya dan admin.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $this->changeStatus($user, $ticket);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStaff() && $ticket->service_unit_id === $user->service_unit_id;
    }

    /**
     * Ambil tiket: staff unit terkait atau admin, selama belum ditugaskan dan belum final.
     */
    public function claim(User $user, Ticket $ticket): bool
    {
        if ($ticket->assigned_to !== null || in_array($ticket->status, ['closed', 'rejected'], true)) {
            return false;
        }

        return $this->changeStatus($user, $ticket);
    }

    /**
     * Penugasan dan pemindahan unit hanya untuk admin.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function move(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    /**
     * Laporan closed tidak bisa dibalas lagi.
     */
    public function comment(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === 'closed') {
            return false;
        }

        return $this->changeStatus($user, $ticket) || $ticket->user_id === $user->id;
    }

    /**
     * Catatan internal hanya untuk staff unitnya dan admin.
     */
    public function manageInternalNotes(User $user, Ticket $ticket): bool
    {
        return $this->changeStatus($user, $ticket);
    }

    /**
     * Rating hanya sekali, oleh pelapor, dan hanya saat laporan berstatus resolved.
     */
    public function rate(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id
            && $ticket->status === 'resolved'
            && $ticket->rating === null;
    }
}

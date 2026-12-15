<?php

namespace App\Exceptions;

use App\Models\Ticket;
use Exception;

/**
 * Versi yang dikirim klien sudah kadaluarsa (Lost Update dicegah).
 * Calon API akan menerjemahkan exception ini menjadi 409 Conflict.
 */
class StaleTicketException extends Exception
{
    public function __construct(public readonly Ticket $latestTicket)
    {
        parent::__construct('Tiket sudah diubah petugas lain.');
    }

    public function latestTicket(): Ticket
    {
        return $this->latestTicket;
    }
}

<?php

namespace App\Exceptions;

use Exception;

/**
 * Transisi status tidak ada dalam peta state machine Ticket::TRANSITIONS.
 * Calon API akan menerjemahkan exception ini menjadi 422 Unprocessable Entity.
 */
class IllegalTicketTransitionException extends Exception
{
    public function __construct(
        public readonly string $fromStatus,
        public readonly string $toStatus,
    ) {
        parent::__construct("Transisi status {$fromStatus} ke {$toStatus} tidak diizinkan.");
    }
}

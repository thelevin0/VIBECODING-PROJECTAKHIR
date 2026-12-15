<?php

namespace App\Exceptions;

use Exception;

/**
 * Dipetakan menjadi 403 bila suatu hari ada endpoint API yang mencoba
 * mengubah atau menghapus baris audit.
 */
class ImmutableAuditException extends Exception
{
}

<?php

namespace App\Models;

use App\Exceptions\ImmutableAuditException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketHistory extends Model
{
    use HasFactory;

    public const ACTION_CREATED = 'created';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_ASSIGNED = 'assigned';

    public const ACTION_CLAIMED = 'claimed';

    public const ACTION_MOVED = 'moved';

    protected $fillable = [
        'ticket_id',
        'user_id',
        'actor_name',
        'action',
        'from_status',
        'to_status',
        'version',
        'note',
        'ip_address',
    ];

    /**
     * Jejak audit bersifat append-only: bisa ditulis, tidak boleh diubah/dihapus aplikasi.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new ImmutableAuditException('Riwayat audit tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new ImmutableAuditException('Riwayat audit tidak dapat dihapus.');
        });
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

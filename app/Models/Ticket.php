<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    public const TYPES = ['complaint', 'help_request', 'suggestion'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed', 'rejected'];

    /**
     * State machine tiket. Status akhir (closed, rejected) tidak punya transisi keluar.
     */
    public const TRANSITIONS = [
        'open' => ['in_progress', 'rejected'],
        'in_progress' => ['resolved', 'rejected'],
        'resolved' => ['closed'],
        'closed' => [],
        'rejected' => [],
    ];

    /**
     * Nilai di memory saat tiket baru dibuat (DB juga punya default yang sama).
     */
    protected $attributes = [
        'version' => 1,
    ];

    protected $fillable = [
        'ticket_number',
        'tracking_code',
        'type',
        'user_id',
        'is_anonymous',
        'reporter_name',
        'reporter_email',
        'service_unit_id',
        'category_id',
        'assigned_to',
        'title',
        'description',
        'incident_date',
        'priority',
        'status',
        'version',
        'official_response',
        'responded_at',
        'rating',
        'feedback',
        'resolved_at',
        'due_at',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'incident_date' => 'date',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'due_at' => 'datetime',
            'version' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(ServiceUnit::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class);
    }

    /**
     * @return array<int, string>
     */
    public function allowedStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedStatuses(), true);
    }

    /**
     * Tiket aktif yang sudah melewati batas waktu SLA dianggap terlambat.
     * Tiket selesai/ditolak tidak lagi masuk pemantauan.
     */
    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && in_array($this->status, ['open', 'in_progress'], true)
            && $this->due_at->isPast();
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('due_at')
            ->whereIn('status', ['open', 'in_progress'])
            ->where('due_at', '<', now());
    }

    public function scopeDueSoon($query)
    {
        return $query->whereNotNull('due_at')
            ->whereIn('status', ['open', 'in_progress'])
            ->where('due_at', '>=', now())
            ->where('due_at', '<=', now()->addHours((int) config('sla.soon_hours', 24)));
    }
}

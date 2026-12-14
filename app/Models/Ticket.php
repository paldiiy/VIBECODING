<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Enums\TicketStatus;
use App\Support\SlaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'category_id', 'location_id', 'assignee_id',
        'title', 'description', 'priority', 'status', 'version',
        'response_due_at', 'resolution_due_at', 'responded_at', 'resolved_at',
        'reopened_at', 'resolution_type', 'resolution_note', 'rating', 'review',
    ];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => TicketStatus::class,
            'resolution_type' => ResolutionType::class,
            'version' => 'integer',
            'rating' => 'integer',
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class)->latest('created_at');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('user_id', $user->id);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', TicketStatus::Resolved)
            ->whereNotNull('resolution_due_at')
            ->where('resolution_due_at', '<', now());
    }

    public function slaIndicator(): array
    {
        return SlaStatus::for($this);
    }

    public function isOverdue(): bool
    {
        return $this->status !== TicketStatus::Resolved
            && $this->resolution_due_at !== null
            && now()->greaterThan($this->resolution_due_at);
    }

    public function canBeReopenedBy(User $user): bool
    {
        return $user->id === $this->user_id
            && $this->status === TicketStatus::Resolved
            && $this->resolved_at !== null
            && now()->lessThanOrEqualTo($this->resolved_at->copy()->addDays(3));
    }
}

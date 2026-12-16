<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Next Review Period entry (NFS): the date to look at the lead again,
 * why, and who set it - they are reminded on that date
 * (NextReviewReminderService), once (reminded_at).
 */
class LeadNextReview extends Model
{
    protected $fillable = [
        'lead_id',
        'review_date',
        'note',
        'created_by',
    ];

    protected $casts = [
        'review_date' => 'date:Y-m-d',
        'reminded_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function isDueToday(): bool
    {
        return $this->review_date->isToday();
    }

    public function isPast(): bool
    {
        return $this->review_date->lt(now()->startOfDay());
    }
}

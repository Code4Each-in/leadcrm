<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One home address in an applicant's history (sort_order 0 is the
 * current address) - see LeadApplicant.
 */
class LeadApplicantAddress extends Model
{
    protected $fillable = ['lead_applicant_id', 'address', 'living_since', 'sort_order'];

    protected $casts = [
        'living_since' => 'date',
    ];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(LeadApplicant::class, 'lead_applicant_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A lender an NFS application can be submitted to - picked at the
 * Funding Manager's "Submitted" stage (lead_lender) and as the lender
 * on "Funded" (leads.funded_lender_id).
 */
class Lender extends Model
{
    protected $fillable = [
        'name',
        'homeowner_required',
        'limited_company_required',
        'min_monthly_turnover',
        'min_trading_months',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'homeowner_required' => 'boolean',
        'limited_company_required' => 'boolean',
        'min_monthly_turnover' => 'decimal:2',
        'min_trading_months' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Lenders Qualifying Calculator - the "Results" rule of
     * Calculator-Lender Criteria.xlsx: the customer meets every one of
     * the lender's criteria (homeowner / limited company only when the
     * lender requires it, and at least its minimum monthly turnover and
     * trading months).
     */
    public function isEligible(bool $homeowner, bool $limitedCompany, float $monthlyTurnover, int $tradingMonths): bool
    {
        return ($homeowner || !$this->homeowner_required)
            && ($limitedCompany || !$this->limited_company_required)
            && $monthlyTurnover >= (float) $this->min_monthly_turnover
            && $tradingMonths >= $this->min_trading_months;
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Lenders still in use - inactive ones are kept only for past leads (Lender Management). */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Leads that were submitted to this lender or funded by it - a lender in use can't be deleted. */
    public function usedByLeadsCount(): int
    {
        return Lead::withTrashed()
            ->where(fn ($q) => $q->where('funded_lender_id', $this->id)
                ->orWhereHas('submittedLenders', fn ($q) => $q->where('lenders.id', $this->id)))
            ->count();
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class)->withPivot('submitted_by')->withTimestamps();
    }
}

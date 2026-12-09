<?php

namespace App\Models;

use App\Support\LeadPricingCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadPricing extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lead_id',
        'supplier_id',
        'rate_type',
        'contract_term_months',
        'total_eac_kwh',
        'day_consumption_kwh',
        'evening_consumption_kwh',
        'night_consumption_kwh',
        'weekend_consumption_kwh',
        'sc_pence_per_day',
        'unit_rate_pence',
        'night_unit_rate_pence',
        'evening_unit_rate_pence',
        'weekend_unit_rate_pence',
        'uplift_pence',
        'annual_spend',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * Stored pricing statuses. Draft and Published are MIS's own
     * one-way publish step. Approved and Declined are no longer set -
     * they remain only on historical records from the retired
     * Account Manager approve / decline review. Every status other
     * than Draft is locked - a change is always a new pricing record.
     */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DECLINED = 'declined';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PUBLISHED => 'Published',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_DECLINED => 'Declined',
    ];

    /**
     * Contract terms offered in the Add / Edit Pricing forms: 1-5
     * years, stored in contract_term_months (12-60). The forms only
     * accept these (LeadPricingValidationRules::rules(formOptions:
     * true)); older records and CSV rows may hold any term in the
     * 1-120 month range, and a draft keeps its own term when edited.
     */
    public const CONTRACT_TERM_YEARS = [1, 2, 3, 4, 5];

    public const CONTRACT_TERM_OPTIONS = [12, 24, 36, 48, 60];

    protected $casts = [
        'total_eac_kwh' => 'decimal:2',
        'day_consumption_kwh' => 'decimal:2',
        'evening_consumption_kwh' => 'decimal:2',
        'night_consumption_kwh' => 'decimal:2',
        'weekend_consumption_kwh' => 'decimal:2',
        'sc_pence_per_day' => 'decimal:4',
        'unit_rate_pence' => 'decimal:4',
        'night_unit_rate_pence' => 'decimal:4',
        'evening_unit_rate_pence' => 'decimal:4',
        'weekend_unit_rate_pence' => 'decimal:4',
        'uplift_pence' => 'decimal:4',
        'annual_spend' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    protected $appends = ['status_label', 'contract_term_label', 'total_contract_value'];

    /**
     * "3 years" for a whole number of years, otherwise "18 months"
     * (older records / CSV imports).
     */
    public static function contractTermLabel(?int $months): string
    {
        if (!$months) {
            return '-';
        }

        if ($months % 12 === 0) {
            $years = intdiv($months, 12);

            return $years . ' ' . ($years === 1 ? 'year' : 'years');
        }

        return $months . ' months';
    }

    public function getContractTermLabelAttribute(): string
    {
        return self::contractTermLabel($this->contract_term_months);
    }

    /**
     * Annual Spend over the whole contract term
     * (LeadPricingCalculator::totalContractValue()).
     */
    public function getTotalContractValueAttribute(): ?float
    {
        if ($this->annual_spend === null || !$this->contract_term_months) {
            return null;
        }

        return LeadPricingCalculator::totalContractValue((float) $this->annual_spend, (int) $this->contract_term_months);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isDeclined(): bool
    {
        return $this->status === self::STATUS_DECLINED;
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function isMultiRate(): bool
    {
        return $this->rate_type === 'multi';
    }
}

<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One person in the Applicant & Address Details section (NFS): the
 * main applicant (is_primary - their name, DOB, email and mobile are
 * the lead's customer details) or another owner / director. Each has
 * a home owner status and an address history, current address first,
 * that must cover at least HISTORY_YEARS.
 */
class LeadApplicant extends Model
{
    public const HISTORY_YEARS = 3;

    public const HOME_OWNER_STATUSES = [
        'Owner with Mortgage',
        'Owner without Mortgage',
        'Living with Parents',
        'Living with Family',
        'Tenant',
    ];

    protected $fillable = [
        'lead_id', 'is_primary', 'name', 'date_of_birth', 'email', 'mobile_no', 'home_owner_status', 'sort_order',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'date_of_birth' => 'date',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(LeadApplicantAddress::class)->orderBy('sort_order');
    }

    /**
     * The date the address history reaches back to: the oldest
     * address's Living Since. Null with no addresses.
     */
    public static function historyStart(iterable $livingSince): ?CarbonInterface
    {
        $dates = collect($livingSince)->filter()->map(fn ($date) => Carbon::parse($date));

        return $dates->isEmpty() ? null : $dates->min();
    }

    /**
     * Whether addresses living since these dates cover the last
     * HISTORY_YEARS years.
     */
    public static function coversHistory(iterable $livingSince): bool
    {
        $start = self::historyStart($livingSince);

        return $start !== null && $start->lte(today()->subYears(self::HISTORY_YEARS));
    }

    /**
     * "2 years 4 months" - how far back the history reaches.
     */
    public static function periodLabel(?CarbonInterface $from, ?CarbonInterface $to = null): string
    {
        if (!$from) {
            return '0 months';
        }

        $diff = $from->diff($to ?? today());
        $parts = array_filter([
            $diff->y ? $diff->y . ' ' . ($diff->y === 1 ? 'year' : 'years') : null,
            $diff->m ? $diff->m . ' ' . ($diff->m === 1 ? 'month' : 'months') : null,
        ]);

        return $parts ? implode(' ', $parts) : 'Less than a month';
    }

    public function hasFullHistory(): bool
    {
        return self::coversHistory($this->addresses->pluck('living_since'));
    }

    public function historyLabel(): string
    {
        return self::periodLabel(self::historyStart($this->addresses->pluck('living_since')));
    }
}

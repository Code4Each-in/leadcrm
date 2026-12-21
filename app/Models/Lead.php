<?php

namespace App\Models;

use App\Support\LeadStages;
use App\Support\RoleLabels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    use SoftDeletes;

    protected $table = 'leads';

    protected $fillable = [
        'lead_id',
        'lead_date',
        'base_lead_id',
        'site_sequence',
        'sites_count',
        'pending_sites',
        'product_id',
        'company_type',
        'company_business_name',
        'company_number',
        'business_start_date',
        'contract_start_date',
        'contract_end_date',
        'renewal_reminder_sent_at',
        'business_type',
        'business_registered_address',
        'business_trading_address',
        'same_as_registered_address',
        'customer_name',
        'contact_person',
        'date_of_birth',
        'dob_day_unknown',
        'phone_no',
        'mobile_no',
        'email',
        'gross_sales',
        'funds_required',
        'funds_term_months',
        'home_owner',
        'vat_registered',
        'loan_purpose',
        'funds_usage_details',
        'supply_address',
        // 'postcode' - no longer collected; the column is kept for
        // older leads' data but nothing writes it.
        'number_of_sites',
        'fuel_types',
        'mpan',
        'mpan_duplicate',
        'mprn',
        'spid',
        'status',
        'draft_stage',
        'notes',
        'created_by',
        'assigned_to',
        'assigned_by',
        'account_executive_id',
        'ae_assigned_at',
        'account_manager_id',
        'intended_account_manager_id',
        'am_assigned_at',
        'process_started_at',
        'process_started_by',
        'closed_at',
        'closed_by',
        'hold_at',
        'hold_by',
        'lost_at',
        'lost_by',
    ];

    protected $casts = [
        'ae_assigned_at' => 'datetime',
        'am_assigned_at' => 'datetime',
        'process_started_at' => 'datetime',
        'closed_at' => 'datetime',
        'hold_at' => 'datetime',
        'lost_at' => 'datetime',
        'business_start_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'renewal_reminder_sent_at' => 'datetime',
        // NFS "Funded" stage details - set by the workflow only (not fillable).
        'funded_date' => 'date',
        'funded_amount' => 'decimal:2',
        'payback_amount' => 'decimal:2',
        'loan_term_months' => 'integer',
        'split_percent' => 'decimal:2',
        'expected_renewal_date' => 'date',
        // Lenders Qualifying Calculator (NFS) - set by LenderEligibilityController only.
        'calc_limited_company' => 'boolean',
        'calc_monthly_turnover' => 'decimal:2',
        'calc_homeowner' => 'boolean',
        'calc_trading_months' => 'integer',
        'calc_checked_at' => 'datetime',
        'lead_date' => 'date',
        'pending_sites' => 'array',
        'fuel_types' => 'array',
        'date_of_birth' => 'date',
        'dob_day_unknown' => 'boolean',
        'mpan_duplicate' => 'boolean',
        'same_as_registered_address' => 'boolean',
    ];

    protected $appends = ['display_id', 'status_label'];

    // Per-site CSV data for a pending Multiple Site draft - internal
    // until the batch is expanded, never needed by the listing JSON.
    protected $hidden = ['pending_sites'];

    /**
     * Stored status values. STATUS_PUBLISHED is what the UI calls
     * "Open" - the stored value is deliberately left as "published"
     * (only the label changes, see statusLabel()). STATUS_ASSIGNED
     * was set when MIS/Admin assigned an open lead to an Account
     * Executive under the old MIS -> AE -> Account Manager workflow;
     * it is kept only for leads that were assigned that way.
     */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ASSIGNED = 'assigned';

    // Old MIS -> AE -> Account Manager workflow - no longer set, kept
    // so leads still in these stages display and can be reassigned.
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SENT_BACK = 'sent_back';

    // MIS -> Account Manager workflow (see LeadWorkflowService). A
    // declined pricing doesn't change the lead's status - the lead
    // stays with its Account Manager; see pricingStage().
    public const STATUS_WITH_ACCOUNT_MANAGER = 'with_account_manager';
    public const STATUS_HOLD = 'hold';
    public const STATUS_LOST = 'lost';
    public const STATUS_CLOSED = 'closed';

    /**
     * Lead Staging (AU Savers only) - the stages of the lead's journey,
     * as laid out in the Lead Stages Flow sheet. They are ordinary
     * values of the one status column, not a separate field - except
     * the AE's two pre-submission stages (Call Back / Awaiting
     * Additional Information), which are drafts: see draftStages().
     * An AU Savers lead goes straight from Draft to
     * STATUS_LEAD_SUBMITTED_TO_PRICING when published (see
     * LeadObserver::saving()) instead of Open, and once assigned a
     * staged lead is "with the Account Manager" (see
     * isWithAccountManager()). STATUS_SENT_BACK is the old workflow's
     * stored value, reused. Sent Back to AE and Meter Information -
     * Incorrect/Incomplete hand the lead back to its AE to edit (see
     * AE_RETURN_STAGES).
     */
    public const STATUS_LEAD_SUBMITTED_TO_PRICING = 'lead_submitted_to_pricing';

    public const STATUS_PRICING_REQUEST_RECEIVED = 'pricing_request_received';
    public const STATUS_PRICING_IN_PROGRESS = 'pricing_in_progress';
    public const STATUS_QUOTES_SENT_TO_CUSTOMER = 'quotes_sent_to_customer';
    public const STATUS_REFRESH_QUOTES_REQUESTED = 'refresh_quotes_requested';
    public const STATUS_REFRESHED_QUOTES_SENT_TO_AM = 'refreshed_quotes_sent_to_am';
    public const STATUS_REFRESHED_QUOTES_SENT_TO_CUSTOMER = 'refreshed_quotes_sent_to_customer';

    /**
     * MIS hands the lead to an Account Manager - set together with the
     * assignment (LeadWorkflowService::setStage() with an Account
     * Manager), never on its own.
     */
    public const STATUS_ASSIGN_TO_AM = 'assign_to_am';

    public const STATUS_NO_QUOTES_AVAILABLE = 'no_quotes_available';
    public const STATUS_DECLINED_BY_SUPPLIER = 'declined_by_supplier';
    public const STATUS_SUPPLIER_NOT_AVAILABLE = 'supplier_not_available';
    public const STATUS_METER_PROFILE_SUPPLIER_NA = 'meter_profile_supplier_na';
    public const STATUS_METER_PROFILE_ISSUE = 'meter_profile_issue';
    public const STATUS_METER_INFO_INCORRECT = 'meter_info_incorrect';
    public const STATUS_OUT_OF_SUPPLIER_CRITERIA = 'out_of_supplier_criteria';
    public const STATUS_LOST_TO_COMPETITION = 'lost_to_competition';
    public const STATUS_PRICING_DECLINED_BY_CUSTOMER = 'pricing_declined_by_customer';

    // The Account Manager's first stage - they have started working the lead.
    public const STATUS_WORK_IN_PROGRESS = 'work_in_progress';

    public const STATUS_TENDER_SUBMITTED = 'tender_submitted';
    public const STATUS_TENDER_AWAITING_QUOTES = 'tender_awaiting_quotes';
    public const STATUS_TENDER_QUOTES_RECEIVED = 'tender_quotes_received';
    public const STATUS_TENDER_QUOTES_SENT = 'tender_quotes_sent';
    public const STATUS_TENDER_REFRESH_REQUESTED = 'tender_refresh_requested';

    public const STATUS_LOA_ISSUED = 'loa_issued';
    public const STATUS_LOA_SIGNED = 'loa_signed';
    public const STATUS_LOA_SUBMITTED = 'loa_submitted';
    public const STATUS_LOA_REJECTED = 'loa_rejected';

    public const STATUS_CONTRACTS_ISSUED = 'contracts_issued';
    public const STATUS_CONTRACTS_SIGNED = 'contracts_signed';
    public const STATUS_CONTRACTS_SUBMITTED = 'contracts_submitted';
    public const STATUS_CONTRACT_REJECTED = 'contract_rejected';
    public const STATUS_CONTRACT_REGISTRATION_PENDING = 'contract_registration_pending';
    // A stage like any other - it does not close the lead.
    public const STATUS_CONTRACT_LIVE = 'contract_live';

    /**
     * NFS Lead Staging - the MIS stages (the "MIS" group in Stage
     * Management, NFS only). A published NFS lead starts at Assigned to
     * MIS (LeadObserver::saving()); MIS moves it on from there, with a
     * note. Lead Assigned to FM is set together with assigning the
     * Funding Manager (like Assign to AM), and Lead Sent back to FS/AE
     * hands the lead back to its Funding Specialist to edit
     * (AE_RETURN_STAGES).
     */
    public const STATUS_ASSIGNED_TO_MIS = 'assigned_to_mis';
    public const STATUS_ASSIGNED_TO_FM = 'assigned_to_fm';
    public const STATUS_SENT_BACK_TO_FS = 'sent_back_to_fs';
    public const STATUS_VOICE_LOG_ATTACHED = 'voice_log_attached';
    public const STATUS_VOICE_LOG_NOT_FOUND = 'voice_log_not_found';
    public const STATUS_LEAD_REJECTED = 'lead_rejected';

    /**
     * NFS Lead Staging - the Funding Manager stages that ask for more
     * than a note (the rest are only keys in Stage Management):
     * Submitted - the lenders the application went to (lead_lender);
     * Funded - the funding details (funded_* columns).
     */
    public const STATUS_SUBMITTED_TO_LENDERS = 'submitted_to_lenders';
    public const STATUS_FUNDED = 'funded';

    /**
     * The seeded draft stages, picked in the Save dialog of an AU Savers
     * lead (see draftStages() - managed in Stage Management). The lead
     * stays a draft (status "draft") - only leads.draft_stage remembers
     * which one - so it keeps every draft rule: private to its creator,
     * who can edit and delete it.
     */
    public const DRAFT_STAGE_CALL_BACK = 'call_back';
    public const DRAFT_STAGE_AWAITING_INFO = 'awaiting_additional_information';

    /**
     * The Lead Staging stages (group, name, who may pick them, for which
     * products) are managed from Stage Management - see App\Models\
     * LeadStage, read through App\Support\LeadStages. A stage's key is
     * the stored status value; the STATUS_* constants above name the
     * ones the workflow itself sets or reacts to (AE_RETURN_STAGES,
     * REVISION_STAGES, publishing to STATUS_LEAD_SUBMITTED_TO_PRICING).
     */

    /** Labels for the statuses that are not stages. */
    public const BASE_STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PUBLISHED => 'Open',
        self::STATUS_ASSIGNED => 'Assigned',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_WITH_ACCOUNT_MANAGER => 'With Account Manager',
        self::STATUS_HOLD => 'Hold',
        self::STATUS_LOST => 'Lost',
        self::STATUS_CLOSED => 'Closed',
    ];

    /**
     * Stages that hand the lead back to its AE (the creator) to edit -
     * "Lead assigned back to AE to Edit" in the sheet. The AE may edit
     * (not delete) the lead until someone moves it to another stage.
     */
    public const AE_RETURN_STAGES = [
        self::STATUS_SENT_BACK,
        self::STATUS_METER_INFO_INCORRECT,
        self::STATUS_SENT_BACK_TO_FS,
    ];

    /**
     * Of AE_RETURN_STAGES, the ones that need an AE creator to send
     * the lead to, and a note saying what they must provide.
     */
    public const SEND_BACK_STAGES = [
        self::STATUS_SENT_BACK,
        self::STATUS_SENT_BACK_TO_FS,
    ];

    /**
     * Stages set together with assigning the Account / Funding Manager
     * (the lead page's Assign modal) - never on their own.
     */
    public const ASSIGN_STAGES = [
        self::STATUS_ASSIGN_TO_AM,
        self::STATUS_ASSIGNED_TO_FM,
    ];

    /**
     * Stages that send the lead back to MIS for refreshed quotes - the
     * MIS user responsible for the lead is told (see
     * LeadWorkflowService::revisionRecipient()).
     */
    public const REVISION_STAGES = [
        self::STATUS_REFRESH_QUOTES_REQUESTED,
        self::STATUS_TENDER_REFRESH_REQUESTED,
    ];

    /**
     * Statuses in which an AE holds the lead (old workflow only).
     * STATUS_SENT_BACK is no longer one of them - it is a stage.
     */
    public const AE_STAGE_STATUSES = [
        self::STATUS_ASSIGNED,
        self::STATUS_IN_PROGRESS,
    ];

    /**
     * Statuses that end a lead's journey - nothing more can be done.
     */
    public const FINISHED_STATUSES = [
        self::STATUS_LOST,
        self::STATUS_CLOSED,
    ];


    private static function stages(): LeadStages
    {
        return app(LeadStages::class);
    }

    /**
     * Every stage value a lead may hold - deleted stages included, so
     * history (and a lead at a stage retired before Stage Management)
     * still counts as staged.
     *
     * @return array<int, string>
     */
    public static function stageStatuses(): array
    {
        return self::stages()->keys();
    }

    /**
     * Stored status => display label, stages included.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return self::BASE_STATUS_LABELS + self::stages()->labels();
    }

    /**
     * Every status a lead can be in after Open, i.e. anything set by
     * the assignment workflow rather than by publishing.
     *
     * @return array<int, string>
     */
    public static function workflowStatuses(): array
    {
        return [
            self::STATUS_ASSIGNED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_WITH_ACCOUNT_MANAGER,
            self::STATUS_HOLD,
            self::STATUS_LOST,
            self::STATUS_CLOSED,
            ...self::stageStatuses(),
        ];
    }

    /**
     * Workflow statuses in which the lead is still live (not Lost or
     * Closed). A lead on Hold is paused, not finished.
     *
     * @return array<int, string>
     */
    public static function activeWorkflowStatuses(): array
    {
        return [
            self::STATUS_ASSIGNED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_WITH_ACCOUNT_MANAGER,
            self::STATUS_HOLD,
            ...self::stageStatuses(),
        ];
    }

    /**
     * The Account Manager is working the lead (when it is assigned -
     * see isWithAccountManager()): just assigned with no stage, or at
     * any Lead Staging stage. Hold is not included.
     *
     * @return array<int, string>
     */
    public static function accountManagerActiveStatuses(): array
    {
        return [
            self::STATUS_WITH_ACCOUNT_MANAGER,
            ...self::stageStatuses(),
        ];
    }

    /**
     * Draft stages (Call Back, Awaiting Additional Information, and any
     * added in Stage Management), key => name - deleted ones included,
     * so a draft's stage always has a label.
     *
     * @return array<string, string>
     */
    public static function draftStageLabels(): array
    {
        return self::stages()->draftLabels();
    }

    /**
     * The active draft stages offered to $user (every one when null)
     * for $productId's leads.
     *
     * @return array<string, string>
     */
    public static function draftStages(?User $user = null, ?int $productId = null): array
    {
        return self::stages()->draftsFor($user, $productId);
    }

    public static function isDraftStage(?string $key): bool
    {
        return array_key_exists((string) $key, self::draftStageLabels());
    }

    /**
     * The Save dialog's options (create, and edit while still a
     * draft): the draft stages $user may pick, or submitting the lead
     * to pricing.
     *
     * @return array<string, string>
     */
    public static function saveStages(?User $user = null, ?int $productId = null): array
    {
        return self::draftStages($user, $productId) + [
            self::STATUS_LEAD_SUBMITTED_TO_PRICING => self::statusLabel(self::STATUS_LEAD_SUBMITTED_TO_PRICING),
        ];
    }

    /**
     * Where a lead's current pricing is (see pricingStage()). Worked
     * out from the current pricing record's status - not stored
     * separately. Approved / Declined only appear on historical
     * records from the retired Account Manager approve / decline.
     */
    public const PRICING_STAGE_NONE = 'none';
    public const PRICING_STAGE_DRAFT = 'draft';
    public const PRICING_STAGE_READY = 'ready';
    public const PRICING_STAGE_APPROVED = 'approved';
    public const PRICING_STAGE_DECLINED = 'declined';

    public const PRICING_STAGE_LABELS = [
        self::PRICING_STAGE_NONE => 'No Pricing Yet',
        self::PRICING_STAGE_DRAFT => 'Pricing in Draft',
        self::PRICING_STAGE_READY => 'Pricing Published',
        self::PRICING_STAGE_APPROVED => 'Pricing Approved',
        self::PRICING_STAGE_DECLINED => 'Declined - Awaiting MIS Re-pricing',
    ];

    /**
     * Display label for a stored status value ("published" -> "Open").
     */
    public static function statusLabel(?string $status): string
    {
        return self::statusLabels()[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
    }

    /**
     * As statusLabel(), except that an AU Savers draft shows the stage
     * its AE saved it at (Call Back / Awaiting Additional Information)
     * instead of "Draft".
     */
    public function getStatusLabelAttribute(): string
    {
        if ($this->isDraft() && $this->draft_stage !== null && isset(self::draftStageLabels()[$this->draft_stage])) {
            return self::draftStageLabels()[$this->draft_stage];
        }

        // "With Account Manager" reads "With Funding Manager" on NFS.
        return $this->relabel(self::statusLabel($this->status));
    }

    /**
     * What this lead's product calls the Account Manager role -
     * "Funding Manager" on NFS (see RoleLabels).
     */
    public function amLabel(): string
    {
        return RoleLabels::accountManager((int) $this->product_id);
    }

    /**
     * What this lead's product calls the Account Executive role -
     * "Funding Specialist" on NFS (see RoleLabels).
     */
    public function aeLabel(): string
    {
        return RoleLabels::accountExecutive((int) $this->product_id);
    }

    /**
     * The user's role name as this lead's product calls it.
     */
    public function roleLabel(?User $user): ?string
    {
        return RoleLabels::forUser($user, (int) $this->product_id);
    }

    /**
     * A sentence or label reworded for this lead's product - see
     * RoleLabels::apply().
     */
    public function relabel(?string $text): ?string
    {
        return RoleLabels::apply($text, (int) $this->product_id);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Saved at Call Back / Awaiting Additional Information - its
     * reminders must say what to follow up on, so the note is required.
     */
    public function requiresReminderNote(): bool
    {
        return $this->isDraft() && self::isDraftStage($this->draft_stage);
    }

    /**
     * True for both Open (published) and Assigned - i.e. anything
     * that has been through the one-way Draft -> Publish handoff.
     */
    public function isPublishedOrBeyond(): bool
    {
        return $this->status !== self::STATUS_DRAFT;
    }

    public function isAssigned(): bool
    {
        return $this->status === self::STATUS_ASSIGNED;
    }

    /**
     * True once the assignment workflow has taken over the status
     * (Assigned, In Progress, With Account Manager, Sent Back,
     * Closed). Publishing/editing must never move such a lead back
     * to Open - only the workflow changes its status.
     */
    public function isInWorkflow(): bool
    {
        return in_array($this->status, self::workflowStatuses(), true);
    }

    public function isWithAe(): bool
    {
        return in_array($this->status, self::AE_STAGE_STATUSES, true);
    }

    /**
     * The Account Manager holds the lead - reviewing it, at any Lead
     * Staging stage, or having put it on Hold. A staged lead nobody
     * has been assigned yet is not with anyone.
     */
    public function isWithAccountManager(): bool
    {
        if (in_array($this->status, [self::STATUS_WITH_ACCOUNT_MANAGER, self::STATUS_HOLD], true)) {
            return true;
        }

        return $this->isStaged() && $this->assigned_to !== null;
    }

    public function isStaged(): bool
    {
        return in_array($this->status, self::stageStatuses(), true);
    }

    public function isSentBackToAe(): bool
    {
        return $this->status === self::STATUS_SENT_BACK;
    }

    /**
     * At a stage that hands the lead back to its AE to edit (Sent Back
     * to AE, Meter Information - Incorrect/Incomplete).
     */
    public function isReturnedToAe(): bool
    {
        return $this->hasStaging() && in_array($this->status, self::AE_RETURN_STAGES, true);
    }

    /**
     * This product's "send back to the AE" stage: Lead Sent back to
     * FS/AE on NFS, Sent Back to AE otherwise.
     */
    public function sendBackStage(): string
    {
        return $this->isNfs() ? self::STATUS_SENT_BACK_TO_FS : self::STATUS_SENT_BACK;
    }

    /**
     * This product's assignment stage (set with the Account / Funding
     * Manager): Lead Assigned to FM on NFS, Assign to AM otherwise.
     */
    public function assignStage(): string
    {
        return $this->isNfs() ? self::STATUS_ASSIGNED_TO_FM : self::STATUS_ASSIGN_TO_AM;
    }

    /**
     * NFS qualification: MIS reviews an Open lead (and its voice log)
     * and either assigns it to a Funding Manager (qualified) or sends
     * it back to its Funding Specialist (not qualified) - see
     * LeadWorkflowService::sendBackNotQualified().
     */
    public function awaitsQualification(): bool
    {
        return $this->isNfs() && $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Whether the Lead Staging section applies to this lead: a
     * product with a Pricing section (AU Savers - see
     * requiresPricing()) or NFS (its MIS stages), whether or not it is
     * assigned.
     */
    public function hasStaging(): bool
    {
        return $this->requiresPricing() || $this->isNfs();
    }

    /**
     * Whether a stage can be picked right now: published, and not on
     * Hold (picking a stage would overwrite it), Lost or Closed.
     */
    public function canChangeStage(): bool
    {
        return $this->hasStaging()
            && !$this->isDraft()
            && !$this->isOnHold()
            && !$this->isFinished();
    }

    /**
     * The lead's AE - there is no separate AE assignment: it is the
     * user who created the lead, when they have the AE role. Null
     * otherwise (no "Sent back to AE" possible).
     */
    public function aeCreator(): ?User
    {
        $creator = $this->relationLoaded('creator') ? $this->creator : $this->creator()->first();

        return $creator && $creator->isAe() ? $creator : null;
    }

    public static function stageLabel(?string $stage): ?string
    {
        return in_array($stage, self::stageStatuses(), true) ? self::statusLabel($stage) : null;
    }

    /**
     * The active stages $user may pick, grouped: those assigned to
     * their role in Stage Management, or every stage for Admin / Super
     * Admin - limited to $productId's stages when given.
     *
     * @return array<string, array<string, string>> group => [value => label]
     */
    public static function stageGroupsFor(User $user, ?int $productId = null): array
    {
        $groups = self::stages()->groupedFor($user, $productId);

        // Lead Submitted to Pricing is AU Savers' publish stage - no
        // other product's lead is ever moved to it.
        if ($productId !== null && $productId !== Product::AU_SAVERS_ID) {
            foreach ($groups as $group => $stages) {
                unset($groups[$group][self::STATUS_LEAD_SUBMITTED_TO_PRICING]);

                if ($groups[$group] === []) {
                    unset($groups[$group]);
                }
            }
        }

        return $groups;
    }

    /**
     * Every stage value $user may pick (see stageGroupsFor()).
     *
     * @return array<int, string>
     */
    public static function selectableStagesFor(User $user, ?int $productId = null): array
    {
        return array_values(array_unique(array_merge(
            [],
            ...array_map('array_keys', array_values(self::stageGroupsFor($user, $productId)))
        )));
    }

    /**
     * Active stages, grouped - the listing's stage filter.
     *
     * @return array<string, array<string, string>>
     */
    public static function stageGroups(): array
    {
        return self::stages()->grouped();
    }

    /**
     * Stage value => its group's colour slug (deleted stages included).
     *
     * @return array<string, string>
     */
    public static function stageGroupSlugs(): array
    {
        return self::stages()->slugs();
    }

    /**
     * Products with a Pricing section (AU Savers). Every other product
     * is assigned without any pricing step.
     */
    public function requiresPricing(): bool
    {
        return $this->isAuSavers();
    }

    /**
     * One of the PRICING_STAGE_* values, or null for a product with
     * no pricing.
     */
    public function pricingStage(): ?string
    {
        if (!$this->requiresPricing()) {
            return null;
        }

        $pricing = $this->currentPricing;

        return match (true) {
            !$pricing => self::PRICING_STAGE_NONE,
            $pricing->isDraft() => self::PRICING_STAGE_DRAFT,
            $pricing->isApproved() => self::PRICING_STAGE_APPROVED,
            $pricing->isDeclined() => self::PRICING_STAGE_DECLINED,
            default => self::PRICING_STAGE_READY,
        };
    }

    /**
     * The listing's "Open" stat card: published and not yet with
     * anyone - Open itself, or an AU Savers lead at a stage that
     * hasn't been assigned.
     */
    public function scopeOpenUnassigned($query)
    {
        return $query->where(function ($q) {
            $q->where('status', self::STATUS_PUBLISHED)
                ->orWhere(fn ($q) => $q->whereIn('status', self::stageStatuses())->whereNull('assigned_to'));
        });
    }

    /**
     * The listing's "Assigned" stat card: live and with someone (an
     * Account Manager, or an AE on an old-workflow lead).
     */
    public function scopeAssignedActive($query)
    {
        return $query->whereIn('status', self::activeWorkflowStatuses())->whereNotNull('assigned_to');
    }

    /**
     * Leads $user is allowed to see - the query version of
     * LeadPolicy::view(); keep the two in step. Drafts are only ever
     * visible to their creator. Beyond that, Admin/Super Admin and MIS
     * User see every published lead (on top of leads they created
     * themselves); an Account Executive sees only the leads they
     * created; everyone else sees leads they created or that are (or
     * were) assigned to them as Account Manager.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdminOrAbove() || $user->isMis()) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('status', '!=', self::STATUS_DRAFT);
            });
        }

        if ($user->isAe()) {
            return $query->where('created_by', $user->id);
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere(function (Builder $q) use ($user) {
                    $q->where('status', '!=', self::STATUS_DRAFT)
                        ->where(function (Builder $q) use ($user) {
                            $q->where('assigned_to', $user->id)
                                ->orWhere('account_manager_id', $user->id);
                        });
                });
        });
    }

    /**
     * Query version of isWithAccountManager(): in review or on Hold,
     * or at a Lead Staging stage and assigned.
     */
    public function scopeWithAccountManager(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', [self::STATUS_WITH_ACCOUNT_MANAGER, self::STATUS_HOLD])
                ->orWhere(fn (Builder $q) => $q->whereIn('status', self::stageStatuses())->whereNotNull('assigned_to'));
        });
    }

    /**
     * Published, still live leads of a product with a Pricing section
     * (requiresPricing()) - the leads pricingStage() applies to.
     */
    public function scopeLivePricedLeads(Builder $query): Builder
    {
        return $query->where('product_id', Product::AU_SAVERS_ID)
            ->where('status', '!=', self::STATUS_DRAFT)
            ->whereNotIn('status', self::FINISHED_STATUSES);
    }

    /**
     * pricingStage() === PRICING_STAGE_DECLINED: the Account Manager
     * declined the current pricing and MIS has to re-price.
     */
    public function scopePricingDeclined(Builder $query): Builder
    {
        return $query->livePricedLeads()
            ->whereHas('currentPricing', fn (Builder $q) => $q->where('status', LeadPricing::STATUS_DECLINED));
    }

    /**
     * pricingStage() is PRICING_STAGE_NONE or PRICING_STAGE_DRAFT - MIS
     * still has to publish pricing for the lead.
     */
    public function scopeAwaitingPricing(Builder $query): Builder
    {
        return $query->livePricedLeads()
            ->where(function (Builder $q) {
                $q->doesntHave('pricings')
                    ->orWhereHas('currentPricing', fn (Builder $q) => $q->where('status', LeadPricing::STATUS_DRAFT));
            });
    }

    public function isLost(): bool
    {
        return $this->status === self::STATUS_LOST;
    }

    public function isOnHold(): bool
    {
        return $this->status === self::STATUS_HOLD;
    }

    /**
     * Lost or Closed - the lead's journey is over.
     */
    public function isFinished(): bool
    {
        return in_array($this->status, self::FINISHED_STATUSES, true);
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    /**
     * Whether $user holds the lead now, or is (or was) its Account
     * Manager. The AE of an old-workflow lead deliberately no longer
     * counts - Account Executives aren't part of the workflow.
     */
    public function isTeamMember(User $user): bool
    {
        return in_array($user->id, array_map('intval', array_filter([
            $this->assigned_to,
            $this->account_manager_id,
        ])), true);
    }

    /**
     * Everyone linked to the lead through its own columns - creator,
     * current owner, the MIS / Admin user who assigned it, its Account
     * Manager and (old-workflow leads) its AE - active users only, each
     * once. Who hears about a Lead Staging change.
     */
    public function linkedUsers(): Collection
    {
        return collect([
            $this->creator,
            $this->assignee,
            $this->assigner,
            $this->accountManager,
            $this->accountExecutive,
        ])
            ->filter(fn (?User $user) => $user && !$user->trashed() && (int) $user->status === 1)
            ->unique('id')
            ->values();
    }

    /**
     * Whoever holds the lead right now - the Account Manager it is
     * assigned to (or the AE, on an old-workflow lead).
     * (Named assignee, not assignedTo, so its JSON key doesn't
     * collide with the assigned_to id attribute.)
     */
    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * The MIS / Admin user who last assigned the lead to an Account
     * Manager - who hears about the pricing decision.
     */
    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by')->withTrashed();
    }

    public function accountExecutive()
    {
        return $this->belongsTo(User::class, 'account_executive_id')->withTrashed();
    }

    public function accountManager()
    {
        return $this->belongsTo(User::class, 'account_manager_id')->withTrashed();
    }

    /**
     * The Account Manager named on import ("User Name" column), still
     * waiting for the lead to become assignable - see
     * LeadWorkflowService::assignIntendedAccountManager().
     */
    public function intendedAccountManager()
    {
        return $this->belongsTo(User::class, 'intended_account_manager_id')->withTrashed();
    }

    public function processStarter()
    {
        return $this->belongsTo(User::class, 'process_started_by')->withTrashed();
    }

    public function holder()
    {
        return $this->belongsTo(User::class, 'hold_by')->withTrashed();
    }

    public function lostBy()
    {
        return $this->belongsTo(User::class, 'lost_by')->withTrashed();
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by')->withTrashed();
    }

    /**
     * Full assignment / movement history, oldest first (it reads as
     * a timeline).
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(LeadAssignment::class)->orderBy('created_at')->orderBy('id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function reminders(): HasMany
    {
        return $this->hasMany(LeadReminder::class);
    }
    public function activities()
    {
        return $this->hasMany(LeadActivity::class)->latest();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LeadLog::class)->latest();
    }

    /**
     * Contract documents (the Contract section under Pricing), newest
     * first - see LeadContractController.
     */
    public function contractDocuments(): HasMany
    {
        return $this->hasMany(LeadDocument::class)->latest()->latest('id');
    }

    /**
     * Call recordings (the Voice Log section, NFS), newest first - see
     * LeadVoiceLogController.
     */
    /**
     * Lenders the application was submitted to (NFS "Submitted" stage),
     * in the order they were first recorded.
     */
    public function submittedLenders(): BelongsToMany
    {
        return $this->belongsToMany(Lender::class)
            ->withPivot('submitted_by')
            ->withTimestamps()
            ->orderBy('lead_lender.id');
    }

    /** Next Review Period entries (NFS), latest review date first. */
    public function nextReviews(): HasMany
    {
        return $this->hasMany(LeadNextReview::class)->orderByDesc('review_date')->orderByDesc('id');
    }

    /** Whether the Lenders Qualifying Calculator has been run on this lead. */
    public function hasLenderCalculation(): bool
    {
        return $this->calc_checked_at !== null;
    }

    /**
     * Every lender, each marked eligible or not for the calculator's
     * saved details (see Lender::isEligible()) - empty until it's run.
     *
     * @return \Illuminate\Support\Collection<int, array{lender: Lender, eligible: bool}>
     */
    public function lenderEligibility(): \Illuminate\Support\Collection
    {
        if (!$this->hasLenderCalculation()) {
            return collect();
        }

        return Lender::active()->ordered()->get()->map(fn (Lender $lender) => [
            'lender' => $lender,
            'eligible' => $lender->isEligible(
                (bool) $this->calc_homeowner,
                (bool) $this->calc_limited_company,
                (float) $this->calc_monthly_turnover,
                (int) $this->calc_trading_months,
            ),
        ]);
    }

    /** @return array<int, int> ids of the lenders the saved calculation found eligible */
    public function eligibleLenderIds(): array
    {
        return $this->lenderEligibility()->where('eligible', true)->map(fn ($row) => $row['lender']->id)->values()->all();
    }

    /** The saved calculator details as one line, e.g. for the stage note. */
    public function lenderCalculationSummary(): ?string
    {
        if (!$this->hasLenderCalculation()) {
            return null;
        }

        return 'Limited Company ' . ($this->calc_limited_company ? 'Yes' : 'No')
            . ', Monthly Turnover £' . number_format((float) $this->calc_monthly_turnover, 2)
            . ', Homeowner ' . ($this->calc_homeowner ? 'Yes' : 'No')
            . ', Trading Months ' . (int) $this->calc_trading_months;
    }

    public function calculatorCheckedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calc_checked_by')->withTrashed();
    }

    /** The lender on the NFS "Funded" stage. */
    public function fundedLender(): BelongsTo
    {
        return $this->belongsTo(Lender::class, 'funded_lender_id');
    }

    public function voiceLogs(): HasMany
    {
        return $this->hasMany(LeadVoiceLog::class)->latest()->latest('id');
    }

    /**
     * Applicant & Address Details (NFS): the main applicant first, then
     * the other owners / directors - see LeadApplicantController.
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(LeadApplicant::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function pricings(): HasMany
    {
        // Ties on created_at (same second) fall back to the id, so the
        // first record is always currentPricing() (latestOfMany()).
        return $this->hasMany(LeadPricing::class)->latest()->latest('id');
    }

    /**
     * The most recently created pricing record is the current one -
     * new pricing is always added as a new row rather than
     * overwriting the last, so this simply reflects that ordering
     * instead of needing a separate "is_current" flag.
     */
    public function currentPricing(): HasOne
    {
        return $this->hasOne(LeadPricing::class)->latestOfMany();
    }

    /**
     * Other leads created in the same multisite batch (same
     * base_lead_id), including this one. There is no separate
     * "parent" lead row for the base ID - the site leads themselves
     * carry the relationship.
     */
    public function siblingSites(): HasMany
    {
        return $this->hasMany(Lead::class, 'base_lead_id', 'base_lead_id');
    }

    public function isMultisite(): bool
    {
        return !is_null($this->base_lead_id);
    }

    /**
     * Pricing is only applicable to the AU Savers product - see
     * Product::AU_SAVERS_ID.
     */
    public function isAuSavers(): bool
    {
        return (int) $this->product_id === Product::AU_SAVERS_ID;
    }

    /**
     * NFS leads carry the Voice Log section - Product::NFS_ID.
     */
    public function isNfs(): bool
    {
        return (int) $this->product_id === Product::NFS_ID;
    }

    /**
     * A "Multiple Site" lead saved as a draft, not yet expanded into
     * its batch of site leads - that only happens once it's
     * published (see LeadController::expandMultisiteBatch()).
     */
    public function isPendingMultisite(): bool
    {
        return $this->number_of_sites === 'Multiple Site'
            && is_null($this->base_lead_id);
    }

    /**
     * For a lead flagged mpan_duplicate: the other leads holding its
     * MPAN (or, for a Multiple Site draft, one of its sites' MPANs) -
     * worked out each time, so it stays right as leads are added or
     * deleted. mpan => leads, oldest first.
     *
     * @return array<string, Collection<int, Lead>>
     */
    public function duplicateMpanMatches(): array
    {
        if (!$this->mpan_duplicate) {
            return [];
        }

        $mpans = array_merge([$this->mpan], \App\Support\MultisiteSitesCsv::mpans($this->pending_sites));

        return \App\Support\MpanRegistry::holders($mpans, $this->id);
    }

    /**
     * The Date of Birth as shown on the lead's page: "12 May 1995", or
     * "- May 1995" when only the Month and Year are known (the stored
     * day is then just the 1st - see DateOfBirthParts). "-" when there
     * is none.
     */
    public function dateOfBirthLabel(): string
    {
        if (!$this->date_of_birth) {
            return '-';
        }

        return $this->dob_day_unknown
            ? '- ' . $this->date_of_birth->format('F Y')
            : $this->date_of_birth->format('d M Y');
    }

    /**
     * Lead Overview's "Sites" row: ['label' => 'Multiple Sites (5 Sites)',
     * 'detail' => ?string]. An expanded batch counts its actual site
     * leads (its siblings sharing base_lead_id); a Multiple Site lead
     * not yet expanded counts the sites it holds from its CSV (or its
     * Sites Count). Null when the lead has no site data at all - a
     * product without a Utility / Supply section.
     *
     * @return array{label: string, detail: ?string}|null
     */
    public function siteSummary(): ?array
    {
        $sites = fn (int $count) => $count . ' ' . ($count === 1 ? 'Site' : 'Sites');

        if ($this->base_lead_id) {
            $count = $this->siblingSites()->count();

            return [
                'label' => 'Multiple Sites (' . $sites($count) . ')',
                'detail' => "This is Site {$this->site_sequence} of {$count} - Base #{$this->base_lead_id}",
            ];
        }

        if ($this->number_of_sites === 'Multiple Site') {
            $count = is_array($this->pending_sites) ? count($this->pending_sites) : (int) $this->sites_count;

            return [
                'label' => $count > 0 ? 'Multiple Sites (' . $sites($count) . ')' : 'Multiple Sites',
                'detail' => $this->isDraft() ? 'The site leads are created when this lead is submitted.' : null,
            ];
        }

        if ($this->number_of_sites === 'Single Site') {
            return ['label' => 'Single Site (' . $sites(1) . ')', 'detail' => null];
        }

        return $this->isAuSavers() ? ['label' => '-', 'detail' => null] : null;
    }

    /**
     * Whether a pending Multiple Site draft holds per-site data (from
     * its sites CSV) for exactly as many sites as it will expand into
     * - the precondition for publishing it.
     */
    public function hasValidPendingSites(): bool
    {
        return is_array($this->pending_sites)
            && (int) $this->sites_count > 0
            && count($this->pending_sites) === (int) $this->sites_count;
    }

    /**
     * The business-facing Lead ID where one exists, falling back to
     * the internal id for legacy leads created before lead_id existed.
     */
    public function getDisplayIdAttribute(): string
    {
        return $this->lead_id ?? (string) $this->id;
    }

    /**
     * Route-model binding by the business-facing lead_id first
     * (e.g. "1500-3"), falling back to the internal id for the
     * handful of legacy leads created before lead_id existed.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('lead_id', $value)->first()
            ?? $this->where('id', $value)->first();
    }

    /**
     * The other half of route-model binding: what route() /
     * url() generate into "/leads/{lead}" when a Lead instance
     * (rather than a raw id) is passed in - e.g. route('leads.edit',
     * $lead). Kept in sync with resolveRouteBinding() above via
     * display_id, so a generated URL always resolves back to the
     * same lead.
     */
    public function getRouteKey()
    {
        return $this->display_id;
    }
}

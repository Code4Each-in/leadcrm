<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProducts;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAssignment;
use App\Models\LeadReminder;
use App\Models\Lender;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\LeadCreationService;
use App\Services\LeadIdGenerator;
use App\Services\LeadLogger;
use App\Services\LeadWorkflowService;
use App\Support\BusinessTypeMapper;
use App\Support\DateOfBirthParts;
use App\Exports\MultisiteSitesTemplateExport;
use App\Support\LeadValidationRules;
use App\Support\MpanRegistry;
use App\Support\MultisiteSitesCsv;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

class LeadController extends Controller
{
    use AuthorizesRequests;
    use ScopesProducts;

    public function __construct(private LeadWorkflowService $workflow)
    {
    }

    /**
     * Leads list Stage filter value for every stage that hands a lead
     * back to its AE (Lead::AE_RETURN_STAGES) - the AE's "Sent Back To
     * Me" (dashboard card).
     */
    public const FILTER_RETURNED_TO_AE = 'returned_to_ae';

    public function index(Request $request)
    {
        if ($request->ajax()) {

            $query = Lead::with(['product', 'assignee:id,name']);

            $user = Auth::user();

            $query->visibleTo($user);

            // recordsTotal must reflect the base (role-scoped) set,
            // BEFORE search/status/product filters are applied.
            $recordsTotal = (clone $query)->count();

            if ($request->has('search') && !empty($request->search['value'])) {

                $search = $request->search['value'];

                $query->where(function ($q) use ($search) {

                    $q->where('company_business_name', 'like', "%{$search}%")
                        ->orWhere('company_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");

                    // Status is stored as "published" but shown as
                    // "Open" - so also match the label people see.
                    $matchingStatuses = collect(Lead::statusLabels())
                        ->filter(fn ($label) => str_contains(strtolower($label), strtolower($search)))
                        ->keys()
                        ->all();

                    if ($matchingStatuses) {
                        $q->orWhereIn('status', $matchingStatuses);
                    }

                    // ...and an AU Savers draft's stage (Call Back /
                    // Awaiting Additional Information), shown instead of Draft.
                    $matchingDraftStages = collect(Lead::draftStageLabels())
                        ->filter(fn ($label) => str_contains(strtolower($label), strtolower($search)))
                        ->keys()
                        ->all();

                    if ($matchingDraftStages) {
                        $q->orWhere(fn ($q) => $q->where('status', Lead::STATUS_DRAFT)->whereIn('draft_stage', $matchingDraftStages));
                    }

                });
            }

            /*
            |--------------------------------------------------------------------------
            | Toolbar filters - Status / Product
            |--------------------------------------------------------------------------
            |
            | Sent by the custom selects in the leads toolbar (#statusFilter,
            | #productFilter) via the ajax.data callback on the DataTable.
            | filled() is used instead of has() so an empty string ("All")
            | is correctly treated as "no filter".
            */
            if ($request->filled('status')) {
                // A draft stage is a draft with that draft_stage; "Sent
                // Back To Me" is every stage that hands a lead back to its AE.
                match (true) {
                    $request->status === self::FILTER_RETURNED_TO_AE => $query->whereIn('status', Lead::AE_RETURN_STAGES),
                    Lead::isDraftStage($request->status) => $query->where('status', Lead::STATUS_DRAFT)->where('draft_stage', $request->status),
                    default => $query->where('status', $request->status),
                };
            }

            if ($request->filled('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            $recordsFiltered = (clone $query)->count();

            // The listing's columns, in order (Action isn't sortable).
            $columns = [
                0 => 'id',
                1 => 'product_id',
                2 => 'company_business_name',
                3 => 'customer_name',
                4 => 'status',
            ];

            if ($request->has('order')) {

                $orderColumnIndex = $request->order[0]['column'] ?? 0;
                $orderDirection = $request->order[0]['dir'] ?? 'desc';

                if (isset($columns[$orderColumnIndex])) {

                    $query->orderBy(
                        $columns[$orderColumnIndex],
                        $orderDirection
                    );
                }

            } else {

                $query->latest();

            }

            $start = $request->start ?? 0;
            $length = $request->length ?? 10;

            $leads = $query
                ->skip($start)
                ->take($length)
                ->get();

            // Per-row Edit / Delete visibility, straight from
            // LeadPolicy, so the table never offers an action the
            // server would then reject.
            $leads->each(function (Lead $lead) use ($user) {
                $lead->setAttribute('can_edit', $user->can('update', $lead));
                $lead->setAttribute('can_delete', $user->can('delete', $lead));
            });

            return response()->json([
                'draw' => intval($request->draw),

                'recordsTotal' => $recordsTotal,

                'recordsFiltered' => $recordsFiltered,

                'data' => $leads,
            ]);
        }

        $user = Auth::user();

        $scopedLeads = Lead::visibleTo($user);

        $totalLeadsCount = $this->scopedLeadCounts($user)['total'];

        $productLeadCounts = (clone $scopedLeads)
            ->selectRaw('product_id, count(*) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $products = $this->scopedProductsQuery($user)
            ->get()
            ->map(function ($product) use ($productLeadCounts) {
                $product->leads_count = $productLeadCounts[$product->id] ?? 0;
                return $product;
            });

        return view('leads.index', compact(
            'products',
            'totalLeadsCount'
        ));
    }

    /**
     * The listing's stat cards - the Total, scoped the same way the
     * leads table itself is scoped for the current user (the
     * per-product cards are counted in index()). Shared by index() and
     * updateStatus() / assign(), so the card can be refreshed in place
     * without a full page reload.
     */
    private function scopedLeadCounts(User $user): array
    {
        return [
            'total' => Lead::visibleTo($user)->count(),
        ];
    }

    /**
     * Update only the status of a lead (used by the inline status
     * toggle on the leads listing page). Kept separate from
     * update() because that method requires the full validated
     * payload (product_id, etc.) which the listing page doesn't have.
     */
    public function updateStatus(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);

        [$stageApplies, $draftStage] = $this->applySaveStage($request, $lead);

        $validated = $request->validate([
            'status' => [
                'required',
                'in:draft,published',
                LeadValidationRules::statusCannotRevertFromPublished($lead),
            ],
        ], [
            'status.required' => 'Please select a status.',
            'status.in' => 'Status must be either draft or published.',
        ]);

        if ($stageApplies) {
            $validated['draft_stage'] = $draftStage;
        }

        // A lead in the assignment workflow is past Open already -
        // "publish" is a no-op for it, and must never knock it back to
        // Open (only the workflow changes such a status).
        $alreadyInWorkflow = $lead->isInWorkflow();

        if ($alreadyInWorkflow) {
            unset($validated['status']);
        }

        $wasPendingMultisite = $lead->isPendingMultisite();
        $wasDraft = $lead->isDraft();

        if ($wasPendingMultisite && ($validated['status'] ?? null) === 'published') {
            $this->assertPendingSitesReady($lead);
        }

        // Publishing a draft from the list / Lead Details - it must be
        // as complete as one published from the form.
        if ($wasDraft && ($validated['status'] ?? null) === 'published') {
            $this->assertCompleteForPublish($lead);
        }

        $lead = DB::transaction(function () use ($lead, $validated, $wasPendingMultisite) {

            $lead->update($validated);

            // Published - Open, or Pricing Request Received for an AU
            // Savers lead (see LeadObserver::saving()).
            if ($wasPendingMultisite && !$lead->isDraft()) {
                $lead = $this->expandMultisiteBatch($lead);
            }

            return $lead;
        });

        if ($wasDraft && !$lead->isDraft()) {
            $this->workflow->leadPublished($lead, Auth::user());
            $lead = $lead->fresh();
        }

        $user = Auth::user();

        return response()->json([
            'success' => true,
            'status' => $lead->status,
            'status_label' => $lead->status_label,
            // The lead's own lead_id changes when it's expanded
            // (e.g. "1500" becomes "1500-1") - callers viewing this
            // lead by its old URL need this to redirect to the new one.
            'lead_id' => $lead->lead_id,
            // True when this request just turned one placeholder row
            // into N site leads - the table can't reflect that with
            // the usual single-row DOM update, so the frontend needs
            // to know to reload it from the server instead.
            'expanded' => $wasPendingMultisite && !$lead->isDraft(),
            'message' => match (true) {
                $lead->status === 'draft' => $this->draftSavedMessage($lead),
                $alreadyInWorkflow => "Lead #{$lead->display_id} is already with " . ($lead->assignee?->name ?? $lead->relabel('an Account Manager')) . '.',
                $wasPendingMultisite => $this->batchPublishedMessage($lead),
                default => $this->publishedMessage($lead),
            },
            // A fresh Total so the stat card
            // at the top of the page can be updated without a
            // full page reload.
            'counts' => $this->scopedLeadCounts($user),
        ]);
    }

    /**
     * Turns a pending "Multiple Site" draft into its batch of site
     * leads - one per entry in its pending_sites (see
     * LeadCreationService::expand()).
     */
    private function expandMultisiteBatch(Lead $lead): Lead
    {
        return app(LeadCreationService::class)->expand($lead);
    }

    /**
     * A Multiple Site draft can only be published once it holds a
     * valid sites CSV - one MPAN per site. Checked before anything is
     * changed, so a refused publish leaves the draft exactly as it was.
     */
    private function assertPendingSitesReady(Lead $lead): void
    {
        if (!$lead->hasValidPendingSites()) {
            throw ValidationException::withMessages([
                'sites_csv' => LeadValidationRules::SITES_CSV_REQUIRED_MESSAGE
                    . ' Open the lead in Edit and upload the sites CSV.',
            ]);
        }

        // A draft created with a confirmed duplicate MPAN keeps that
        // confirmation (see LeadCreationService::expand()).
        $errors = MultisiteSitesCsv::validate(
            $lead->pending_sites,
            (int) $lead->sites_count,
            fn (int $i) => 'Site ' . ($i + 1),
            $lead->id,
            (bool) $lead->mpan_duplicate
        );

        if ($errors) {
            throw ValidationException::withMessages(['sites_csv' => $errors]);
        }
    }

    /**
     * Add Lead asks this before saving: which of the MPANs entered (the
     * MPAN field, or every MPAN in the sites CSV) other leads already
     * hold, so the user can confirm creating a duplicate. Each match
     * names the lead, with a link only when the user can open it.
     */
    public function mpanMatches(Request $request)
    {
        $validated = $request->validate([
            'mpans' => ['required', 'array', 'max:500'],
            'mpans.*' => ['nullable', 'string', 'max:20'],
        ]);

        $user = Auth::user();

        $matches = collect(MpanRegistry::holders($validated['mpans']))
            ->map(fn ($leads, $mpan) => [
                'mpan' => (string) $mpan,
                'leads' => $leads->map(fn (Lead $lead) => [
                    'display_id' => $lead->display_id,
                    'name' => $user->can('view', $lead) ? ($lead->company_business_name ?? $lead->customer_name) : null,
                    'url' => $user->can('view', $lead) ? route('leads.show', $lead) : null,
                ])->values(),
            ])
            ->values();

        return response()->json(['matches' => $matches]);
    }

    /**
     * Header-only template for the Multiple Site sites CSV.
     */
    public function sitesTemplate()
    {
        return Excel::download(new MultisiteSitesTemplateExport(), 'multiple-site-template.csv', ExcelType::CSV);
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $products = Product::orderBy('name')->get();
        } else {
            $assignedProductIds = $user->product_id ?? [];

            $products = Product::whereIn('id', $assignedProductIds)
                ->orderBy('name')
                ->get();
        }

        $formToken = $this->issueLeadFormToken();

        return view('leads.create', compact('products', 'formToken'));
    }

    /**
     * One token per visit to the create-lead form. store() consumes
     * it atomically before creating anything, so a double-click, a
     * slow-network retry, or resubmitting a stale back-button page
     * can't create a second batch of leads - see the migration
     * comment on lead_form_tokens for why this lives in the database
     * rather than the session (needs to be race-safe under real
     * concurrent requests, not just sequential ones).
     */
    private function issueLeadFormToken(): string
    {
        // Opportunistic cleanup of old, no-longer-relevant tokens -
        // this table only needs to hold tokens for forms that are
        // still open somewhere.
        DB::table('lead_form_tokens')
            ->where('created_at', '<', now()->subDay())
            ->delete();

        $token = (string) Str::uuid();

        DB::table('lead_form_tokens')->insert([
            'token' => $token,
            'created_at' => now(),
        ]);

        return $token;
    }

    private function leadFormTokenAlreadyUsed(?string $token): bool
    {
        return $token !== null && DB::table('lead_form_tokens')
            ->where('token', $token)
            ->whereNotNull('used_at')
            ->exists();
    }

    /**
     * Returns true the first time a given token is consumed, false
     * on every subsequent attempt (already used, or not a token this
     * app issued).
     */
    private function consumeLeadFormToken(?string $token): bool
    {
        if (!$token) {
            return false;
        }

        $consumed = DB::table('lead_form_tokens')
            ->where('token', $token)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        return $consumed > 0;
    }

    public function store(Request $request)
    {
        // A replay of a form that already created its lead(s) - its
        // MPANs are now "taken" by those very leads, so validating it
        // would show a misleading duplicate-MPAN error. Treat it as
        // the same no-op the token guard below does.
        if ($this->leadFormTokenAlreadyUsed($request->input('form_token'))) {
            return redirect()->route('leads.index');
        }

        DateOfBirthParts::mergeInto($request);

        [$stageApplies, $draftStage] = $this->applySaveStage($request);

        // The user confirmed creating the lead although its MPAN (or a
        // site's) is already used by another lead - see mpanMatches().
        $allowDuplicateMpans = $request->boolean('confirm_duplicate_mpan');

        $validated = $this->validateLeadForm(
            $request,
            LeadValidationRules::rules(allowTakenMpan: $allowDuplicateMpans) + DateOfBirthParts::rules() + ['sites_csv' => self::sitesCsvFileRule()]
        );

        $validated = Arr::except($validated, ['sites_csv', 'lead_date', ...DateOfBirthParts::FIELDS])
            + DateOfBirthParts::attributes($request);

        $sites = $this->sitesFromRequest($request, $validated, allowTaken: $allowDuplicateMpans);

        // Consumed only now that the submission is otherwise valid -
        // a validation failure doesn't burn the token, so the user
        // can fix the form and resubmit the same page. A second
        // request with this same (now-used) token - a double-click,
        // a slow-network retry, or resubmitting a stale back-button
        // page - is a no-op: nothing is created, and since the first
        // request already redirected with a success message, no
        // error is shown for this one either.
        if (!$this->consumeLeadFormToken($request->input('form_token'))) {
            return redirect()->route('leads.index');
        }

        $validated['created_by'] = Auth::id();

        if ($stageApplies) {
            $validated['draft_stage'] = $draftStage;
        }

        $lead = app(LeadCreationService::class)->create($validated, $sites, $allowDuplicateMpans);

        $this->saveFormExtras($lead, $request, $stageApplies ? $draftStage : null);

        // Created straight as Open (no draft step) - that's a publish too.
        if ($lead->isPublishedOrBeyond()) {
            $this->workflow->notifyLeadsPublished(
                $lead->base_lead_id ? $lead->siblingSites()->get() : [$lead],
                Auth::user()
            );
        }

        $message = match (true) {
            $lead->base_lead_id !== null => $this->batchPublishedMessage($lead),
            $lead->isPendingMultisite() => $this->draftSavedMessage($lead) . " Its {$lead->sites_count} site leads will be created when it is published.",
            $lead->isDraft() => $this->draftSavedMessage($lead),
            default => $this->publishedMessage($lead),
        };

        return redirect()
            ->route('leads.index')
            ->with('success', $message);
    }

    /**
     * The Add/Edit form's validation: the field rules, plus - when the
     * lead is being published (or submitted to pricing) - every field
     * except Mobile No. and Date of Birth. Drafts may be saved
     * incomplete. AU Savers meters hidden on the form come back cleared.
     */
    private function validateLeadForm(Request $request, array $rules): array
    {
        $input = $request->all();

        if ($request->input('status') === Lead::STATUS_PUBLISHED) {
            $rules = LeadValidationRules::withPublishRequirements($rules, $input);
        }

        $rules += LeadValidationRules::documentRules() + LeadValidationRules::stageReminderRules($input);

        $validated = $request->validate(
            $rules,
            // Specific messages first - Laravel uses the first that
            // matches, and messages() ends with a catch-all "*.required".
            LeadValidationRules::stageReminderMessages() + LeadValidationRules::documentMessages()
                + LeadValidationRules::messages() + DateOfBirthParts::messages() + self::sitesCsvFileMessages(),
            LeadValidationRules::attributes()
        );

        // Documents and the stage reminder are saved separately, after
        // the lead itself (saveFormExtras()).
        return Arr::except(
            LeadValidationRules::applyMeterToggles($validated, $input),
            ['documents', 'stage_reminder_date', 'stage_reminder_time', 'stage_reminder_note']
        );
    }

    /**
     * After the lead is saved from the Add / Edit form:
     *  - each document in the Documents section becomes a Notes &
     *    Documents entry - on every site of a Multiple Site batch, each
     *    with its own copy of the file;
     *  - an AU Savers lead saved at a draft stage (Call Back / Awaiting
     *    Additional Information) gets the reminder set in the Save
     *    dialog - a normal reminder, so it shows on the lead and on the
     *    creator's dashboard like any other.
     */
    private function saveFormExtras(Lead $lead, Request $request, ?string $draftStage): void
    {
        $leads = $lead->base_lead_id ? $lead->siblingSites()->orderBy('site_sequence')->get() : collect([$lead]);

        foreach ((array) $request->file('documents', []) as $index => $row) {
            $file = $row['file'] ?? null;
            $type = $request->input("documents.{$index}.type");

            if (!$file || !$type) {
                continue;
            }

            $storedPath = null;

            foreach ($leads as $target) {
                $path = 'lead-documents/' . $target->id;

                $filePath = $storedPath
                    ? tap($path . '/' . basename($storedPath), fn ($copy) => Storage::disk('public')->copy($storedPath, $copy))
                    : $file->store($path, 'public');

                $storedPath ??= $filePath;

                $activity = LeadActivity::create([
                    'lead_id' => $target->id,
                    'created_by' => Auth::id(),
                    'document_type' => $type,
                    'content' => null,
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $filePath,
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);

                LeadLogger::activityCreated($target, $activity);
            }
        }

        if ($draftStage && $request->filled('stage_reminder_date') && $request->filled('stage_reminder_time')) {
            $note = trim((string) $request->input('stage_reminder_note'));

            $reminder = LeadReminder::create([
                'lead_id' => $lead->id,
                'created_by' => Auth::id(),
                'reminder_date' => $request->input('stage_reminder_date'),
                'reminder_time' => $request->input('stage_reminder_time'),
                'note' => $note !== '' ? $note : (Lead::draftStageLabels()[$draftStage] ?? ''),
            ]);

            LeadLogger::reminderCreated($lead, $reminder);
        }
    }

    /**
     * A draft published without the form (status toggle / Save dialog
     * on Lead Details) must already hold every required field.
     */
    private function assertCompleteForPublish(Lead $lead): void
    {
        $data = $lead->only(array_merge(
            ['product_id', 'number_of_sites', 'loan_purpose', 'funds_usage_details'],
            LeadValidationRules::REQUIRED_ON_PUBLISH['common'],
            LeadValidationRules::REQUIRED_ON_PUBLISH['funding'],
            LeadValidationRules::REQUIRED_ON_PUBLISH['au_savers'],
            LeadValidationRules::METERS
        ));

        $validator = Validator::make(
            $data,
            LeadValidationRules::withPublishRequirements([], $data),
            LeadValidationRules::messages(),
            LeadValidationRules::attributes()
        );

        if ($validator->fails()) {
            $missing = collect($validator->errors()->keys())
                ->map(fn ($key) => $key === 'meters' ? 'MPAN / MPRN / SPID' : (LeadValidationRules::FIELD_LABELS[$key] ?? $key))
                ->implode(', ');

            throw ValidationException::withMessages([
                'status' => "Lead #{$lead->display_id} can't be published until it is complete. Missing: {$missing}. Please edit the lead to fill them in.",
            ]);
        }
    }

    /**
     * "Lead #1500 published." ("submitted to pricing" for an AU Savers
     * lead), or "... and assigned to John Smith." when publishing
     * handed it to its intended Account Manager (imported leads).
     */
    private function publishedMessage(Lead $lead): string
    {
        $lead = $lead->fresh('assignee') ?? $lead;
        $verb = $lead->requiresPricing() ? 'submitted to pricing' : 'published';

        return $lead->isWithAccountManager() && $lead->assignee
            ? "Lead #{$lead->display_id} {$verb} and assigned to {$lead->assignee->name}."
            : "Lead #{$lead->display_id} {$verb}.";
    }

    /**
     * "Lead #1500 saved as a draft.", or "... saved as Call Back." for
     * an AU Savers draft saved at one of the draft stages.
     */
    private function draftSavedMessage(Lead $lead): string
    {
        return $lead->draft_stage
            ? "Lead #{$lead->display_id} saved as {$lead->status_label}."
            : "Lead #{$lead->display_id} saved as a draft.";
    }

    /**
     * The Save dialog (AU Savers only): the stage picked there decides
     * how the lead is saved - Call Back / Awaiting Additional
     * Information keep it a draft (draft_stage remembers which), Lead
     * Submitted to Pricing publishes it (one-way). Taken while an AU
     * Savers lead is new or still a draft, and refused on any other
     * lead - so a submitted lead can never be moved back to a draft
     * stage, whatever is posted (and the status rules already refuse
     * published -> draft). Sets the request's status to match before
     * it is validated.
     *
     * @return array{0: bool, 1: ?string} whether the dialog applies, the draft stage to store
     */
    private function applySaveStage(Request $request, ?Lead $lead = null): array
    {
        $stage = $request->input('lead_stage');

        if ($lead && !$lead->isDraft()) {
            if (filled($stage)) {
                throw ValidationException::withMessages([
                    'lead_stage' => "Lead #{$lead->display_id} has already been submitted - it cannot be moved back to an earlier stage.",
                ]);
            }

            return [false, null];
        }

        $productId = $request->input('product_id', $lead?->product_id);

        if ((int) $productId !== Product::AU_SAVERS_ID) {
            if (filled($stage)) {
                throw ValidationException::withMessages([
                    'lead_stage' => 'A lead stage can only be chosen for an AU Savers lead.',
                ]);
            }

            return [false, null];
        }

        // No stage posted (the dialog always sends one): the posted
        // status as before - published is the same as Lead Submitted
        // to Pricing, draft a plain Draft, like an imported one.
        if (!filled($stage)) {
            return [false, null];
        }

        // The draft stages offered to this user's role for the product
        // (Stage Management), or submitting to pricing.
        $saveStages = Lead::saveStages(Auth::user(), (int) $productId);

        if (!is_string($stage) || !array_key_exists($stage, $saveStages)) {
            throw ValidationException::withMessages([
                'lead_stage' => 'Please choose the lead\'s stage: ' . implode(', ', $saveStages) . '.',
            ]);
        }

        $draftStage = Lead::isDraftStage($stage) ? $stage : null;

        $request->merge(['status' => $draftStage ? Lead::STATUS_DRAFT : Lead::STATUS_PUBLISHED]);

        return [true, $draftStage];
    }

    /**
     * A Multiple Site lead just published into its batch - $site is
     * any one of its site leads.
     */
    private function batchPublishedMessage(Lead $site): string
    {
        $base = $site->base_lead_id;
        $count = $site->siblingSites()->count();
        $assignee = $site->fresh('assignee')?->assignee;

        $verb = $site->requiresPricing() ? 'submitted to pricing' : 'published';

        return "Lead #{$base} {$verb} as {$count} site leads (#{$base}-1 to #{$base}-{$count})."
            . ($assignee ? " All sites assigned to {$assignee->name}." : '');
    }
    private static function sitesCsvFileRule(): array
    {
        return ['nullable', 'file', 'mimes:csv,txt', 'max:2048'];
    }

    private static function sitesCsvFileMessages(): array
    {
        return [
            'sites_csv.file' => 'Please choose a valid sites CSV file.',
            'sites_csv.mimes' => 'The sites file must be a CSV file.',
            'sites_csv.max' => 'The sites CSV may not be larger than 2MB.',
        ];
    }

    /**
     * Per-site data from the uploaded sites CSV for a Multiple Site
     * lead, validated against its site count (see MultisiteSitesCsv).
     * Required for every Multiple Site lead, draft or published. Null
     * for a Single Site lead.
     */
    private function sitesFromRequest(Request $request, array $validated, ?int $exceptLeadId = null, bool $allowTaken = false): ?array
    {
        if (($validated['number_of_sites'] ?? null) !== 'Multiple Site') {
            return null;
        }

        if (!$request->hasFile('sites_csv')) {
            throw ValidationException::withMessages([
                'sites_csv' => LeadValidationRules::SITES_CSV_REQUIRED_MESSAGE,
            ]);
        }

        $sitesCount = (int) ($validated['sites_count'] ?? 0);

        if ($sitesCount < 1) {
            throw ValidationException::withMessages([
                'sites_count' => 'Please enter the number of sites (1-500) before uploading the sites CSV.',
            ]);
        }

        return MultisiteSitesCsv::fromUpload($request->file('sites_csv'), $sitesCount, $exceptLeadId, $allowTaken);
    }

    public function edit(Lead $lead)
    {
        $this->authorize('update', $lead);

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $products = Product::orderBy('name')->get();
        } else {
            // Now that a lead can be edited by someone other than its
            // creator (e.g. MIS User on a published lead), the editor's
            // own assigned products won't necessarily include the
            // lead's actual product - always add it so the form can
            // still show/preserve the existing selection.
            $assignedProductIds = $user->product_id ?? [];
            $assignedProductIds[] = $lead->product_id;

            $products = Product::whereIn('id', $assignedProductIds)
                ->orderBy('name')
                ->get();
        }

        return view('leads.edit', compact(
            'lead',
            'products'
        ));
    }
    public function update(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);

        DateOfBirthParts::mergeInto($request);

        [$stageApplies, $draftStage] = $this->applySaveStage($request, $lead);

        // The AE editing a lead handed back to them - Update is their
        // answer, and whoever sent it back is told.
        $aeAnswering = $lead->isReturnedToAe() && Auth::user()->isAe();

        $validated = $this->validateLeadForm(
            $request,
            LeadValidationRules::rules($lead, requireSitesCountIfMultiple: false) + DateOfBirthParts::rules() + ['sites_csv' => self::sitesCsvFileRule()]
        );

        $validated = Arr::except($validated, ['sites_csv', 'lead_date', ...DateOfBirthParts::FIELDS])
            + DateOfBirthParts::attributes($request);

        $validated['business_type'] = BusinessTypeMapper::map($validated['business_type'] ?? null);

        if ($stageApplies) {
            $validated['draft_stage'] = $draftStage;
        }

        // The edit form's Update button always posts status=published;
        // for a lead already in the assignment workflow that must not
        // knock it back to Open - only the workflow changes its status.
        if ($lead->isInWorkflow()) {
            unset($validated['status']);
        }

        $wasDraft = $lead->isDraft();

        // Not yet expanded into its batch - a pending Multiple Site
        // draft, or a draft only now being switched to Multiple Site.
        $isUnexpanded = is_null($lead->base_lead_id) && ($wasDraft || $lead->isPendingMultisite());
        $willBeMultisite = (array_key_exists('number_of_sites', $validated)
            ? $validated['number_of_sites']
            : $lead->number_of_sites) === 'Multiple Site';
        $willExpand = $isUnexpanded && $willBeMultisite && ($validated['status'] ?? $lead->status) === 'published';

        if ($isUnexpanded && $willBeMultisite) {
            // The per-site MPANs replace the single MPAN field.
            $validated['mpan'] = null;

            $sitesCount = $validated['sites_count'] ?? $lead->sites_count;

            // A freshly uploaded sites CSV replaces what was held. With
            // no upload, the held sites must still match the site count
            // - otherwise a new CSV is required.
            $holdsValidSites = (clone $lead)->forceFill(['sites_count' => $sitesCount])->hasValidPendingSites();

            if ($request->hasFile('sites_csv') || !$holdsValidSites) {
                $validated['pending_sites'] = $this->sitesFromRequest(
                    $request,
                    [
                        'number_of_sites' => 'Multiple Site',
                        'sites_count' => $sitesCount,
                    ],
                    exceptLeadId: $lead->id,
                    // A draft created with a confirmed duplicate MPAN.
                    allowTaken: (bool) $lead->mpan_duplicate
                );
            }
        } elseif ($isUnexpanded && !$willBeMultisite) {
            // No longer Multiple Site - drop any held site data.
            $validated['pending_sites'] = null;
        }

        if ($willExpand) {
            $this->assertPendingSitesReady(
                (clone $lead)->forceFill(array_intersect_key($validated, array_flip(['sites_count', 'pending_sites'])))
            );
        }

        $lead = DB::transaction(function () use ($lead, $validated, $willExpand) {

            $lead->update($validated);

            if ($willExpand) {
                $lead = $this->expandMultisiteBatch($lead);
            }

            return $lead;
        });

        $this->saveFormExtras($lead, $request, $stageApplies ? $draftStage : null);

        // Published - Open, or Pricing Request Received for an AU
        // Savers lead (see LeadObserver::saving()).
        $published = $wasDraft && !$lead->isDraft();

        if ($published) {
            $this->workflow->leadPublished($lead, Auth::user());
        }

        if ($aeAnswering) {
            $this->workflow->aeUpdatedLead($lead, Auth::user());
        }

        $message = match (true) {
            $willExpand && $published => $this->batchPublishedMessage($lead),
            $published => $this->publishedMessage($lead),
            $lead->isDraft() => $this->draftSavedMessage($lead),
            default => "Lead #{$lead->display_id} updated.",
        };

        return redirect()
            ->route('leads.index')
            ->with('success', $message);
    }
    public function show(Lead $lead)
    {
        $this->authorize('view', $lead);

        $lead->load('product', 'creator', 'assignee');

        // Only needed for AU Savers leads, but cheap enough (and
        // small enough) to just always load rather than branching -
        // the Pricing card itself is what's gated by product.
        $lead->load('currentPricing.supplier');
        $suppliers = Supplier::orderBy('name')->get();

        // The Assign card (pick / change the Account Manager) is for
        // Admin / Super Admin / MIS only. Only fetched for them -
        // $accountManagers is the same list assign() validates
        // against, so the dropdown can never offer an Account Manager
        // the server would then reject.
        $user = Auth::user();

        // An Account Executive sees the lead's overview, stages, notes
        // and reminders only - not its Company / Customer Contact /
        // Utility details, Pricing, Contract, Lead Assignment or Logs.
        $hideFromAe = $user->isAe();

        $canSeeAssignment = $user->isAdminOrAbove() || $user->isMis();
        $canAssign = $user->can('assign', $lead);
        $accountManagers = $canSeeAssignment ? $this->workflow->assignableAccountManagers($lead) : collect();

        // The Assigned Team card (MIS / Account Manager / current
        // owner + workflow buttons + history) is for anyone who can
        // assign and the Account Manager on the lead - never the
        // Account Executive.
        // The Account Manager doesn't get the Lead Assignment Details
        // card at all (Assigned Team, history, assign).
        $canSeeWorkflow = !$hideFromAe && !$user->isManager() && ($canSeeAssignment || $lead->isTeamMember($user));
        $canViewPricing = !$hideFromAe && $user->can('viewPricing', $lead);
        // Hold / Lost / Close - hidden from the Account Manager for now
        // (config/leads.php); the action itself still works.
        $canUpdateStatus = $user->can('updateWorkflowStatus', $lead)
            && (!$user->isManager() || config('leads.am_status_actions'));

        // Lead Staging (AU Savers) - shown to everyone who can see the
        // lead, assigned or not; changed by whoever may edit it, to one
        // of their role's stages (see LeadPolicy::updateStage()). Only
        // "Sent Back to AE" needs an AE creator to send it to.
        $showStaging = $lead->hasStaging();
        $canUpdateStage = $showStaging && $user->can('updateStage', $lead) && $lead->canChangeStage();
        $stageAe = $showStaging ? $lead->aeCreator() : null;
        $stageOptions = $showStaging ? $this->stageOptions($lead, $user) : [];

        // NFS Submitted / Funded: the lenders to pick from, when this
        // user may move the lead to either stage.
        $lenders = $canUpdateStage && collect($stageOptions)->contains(fn ($stages) => isset($stages[Lead::STATUS_SUBMITTED_TO_LENDERS]) || isset($stages[Lead::STATUS_FUNDED]))
            // Active lenders, plus the lead's own funded lender if it has been made inactive since.
            ? Lender::where(fn ($q) => $q->where('is_active', true)->when($lead->funded_lender_id, fn ($q) => $q->orWhere('id', $lead->funded_lender_id)))
                ->ordered()->get(['id', 'name', 'sort_order'])
            : collect();

        // Lenders Qualifying Calculator (NFS) - its own section; at Submitted
        // only the lenders it found eligible can be picked.
        $canViewLenderCalculator = $user->can('viewLenderCalculator', $lead);
        $canUseLenderCalculator = $canViewLenderCalculator && $user->can('useLenderCalculator', $lead);
        $lenderEligibility = $lead->isNfs() ? $lead->lenderEligibility() : collect();
        $eligibleLenderIds = $lenderEligibility->where('eligible', true)->map(fn ($row) => $row['lender']->id)->values()->all();
        if ($lead->hasLenderCalculation()) {
            $lead->loadMissing('calculatorCheckedBy');
        }

        // Next Review Period (NFS) - its own section (LeadPolicy::viewNextReviews()).
        $canViewNextReviews = $user->can('viewNextReviews', $lead);
        $canAddNextReview = $canViewNextReviews && $user->can('addNextReview', $lead);
        $nextReviews = $canViewNextReviews ? $lead->nextReviews()->with('creator:id,name')->get() : collect();

        // What the Funding Manager has recorded so far (NFS).
        if ($lead->isNfs()) {
            $lead->loadMissing('submittedLenders', 'fundedLender');
        }

        // Assign to AM: whoever may both move the lead to that stage and
        // assign it does the two together, in one modal - from the Lead
        // Stages card (picking Assign to AM) or the Assign button.
        $assignViaStage = $canAssign && $canUpdateStage && $accountManagers->isNotEmpty()
            && in_array($lead->assignStage(), Lead::selectableStagesFor($user, (int) $lead->product_id), true);

        // A draft's own stage (Call Back / Awaiting Additional
        // Information / Lead Submitted to Pricing) - set by whoever may
        // edit the draft, its creator, through updateStatus() - the same
        // rules as the Save dialog on Edit.
        // AU Savers only - an NFS draft has no draft stage.
        $canSetDraftStage = $showStaging && $lead->requiresPricing() && $lead->isDraft() && $user->can('update', $lead);

        // The AE's own stages stay pickable-looking (Call Back / Awaiting
        // greyed out) while the lead is at Lead Submitted to Pricing;
        // once MIS moves it on, the control is read-only for them.
        $aeAtSubmission = $showStaging && $user->isAe() && $lead->status === Lead::STATUS_LEAD_SUBMITTED_TO_PRICING;

        // The AE gets the Lead Stages card only while their draft is at
        // Call Back / Awaiting Additional Information - once it's published,
        // whatever the stage, the header's current stage is all they see.
        // The AE also gets it while the lead is handed back to them -
        // what MIS needs, and the Edit link.
        $showStagingCard = $showStaging && (!$user->isAe() || $lead->requiresReminderNote()
            || ($lead->isReturnedToAe() && (int) $lead->created_by === $user->id));

        // Every stage change, newest first, for the Lead Stages section
        // (the same rows the Assignment History shows).
        $stageHistory = $showStaging
            ? LeadAssignment::where('lead_id', $lead->id)
                ->where('action', LeadAssignment::ACTION_STAGE_CHANGED)
                ->latest('id')
                ->get()
            : collect();

        // Contract section (under Pricing) - Super Admin and the lead's Account Manager only
        // (LeadPolicy::viewContracts() / uploadContract()).
        $canViewContracts = !$hideFromAe && $user->can('viewContracts', $lead);
        $canUploadContract = $canViewContracts && $user->can('uploadContract', $lead);
        $contractDocuments = $canViewContracts ? $lead->contractDocuments()->with('uploader:id,name')->get() : collect();

        // Voice Log (NFS) - Admin / Super Admin / MIS / Account Manager play
        // recordings; all but the Account Manager upload them
        // (LeadPolicy::viewVoiceLogs() / uploadVoiceLog()).
        $canViewVoiceLogs = $user->can('viewVoiceLogs', $lead);
        $canUploadVoiceLog = $canViewVoiceLogs && $user->can('uploadVoiceLog', $lead);
        $voiceLogs = $canViewVoiceLogs ? $lead->voiceLogs()->with('uploader:id,name')->get() : collect();

        // Applicant & Address Details (NFS) - Admin / Super Admin /
        // Funding Manager see it (not MIS); the assigned Funding Manager and Admin /
        // Super Admin edit it (LeadPolicy::viewApplicants() / editApplicants()).
        $canViewApplicants = $user->can('viewApplicants', $lead);
        $canEditApplicants = $canViewApplicants && $user->can('editApplicants', $lead);
        $applicants = $canViewApplicants ? $lead->applicants()->with('addresses')->get() : collect();

        // Lead Logs - Admin / Super Admin only.
        $canViewLogs = !$hideFromAe && $user->can('viewLogs', $lead);

        // Reminders - an AE sees them only once the lead is at Call Back /
        // Awaiting Additional Information and has a reminder set, and then
        // read-only (no Add / Edit / Delete).
        $canViewReminders = !$hideFromAe || $this->aeCanViewReminders($lead);
        $canAddReminder = !$hideFromAe;

        // Who handed the lead back to its AE (Sent Back to AE / Meter
        // Information - Incorrect/Incomplete), when and why - shown in
        // the Lead Staging card and to the AE themselves.
        $sentBack = $this->workflow->returnRecord($lead);
        $isSentBackToMe = $sentBack && $lead->aeCreator()?->id === $user->id;

        // A lead on Hold keeps its last stage only in the history.
        // (the newest history row that moved to or away from a stage -
        // e.g. the Hold row's from_status).
        $lastStage = null;

        if ($showStaging && !$lead->isStaged() && !$lead->isDraft()) {
            foreach ($lead->assignments->reverse() as $entry) {
                $lastStage = collect([$entry->to_status, $entry->from_status])
                    ->first(fn ($status) => in_array($status, Lead::stageStatuses(), true));

                if ($lastStage) {
                    break;
                }
            }
        }

        $assignmentHistory = collect();

        if ($canSeeWorkflow) {
            $lead->load('assigner.role', 'accountExecutive', 'accountManager', 'closer.role', 'holder.role', 'lostBy.role');
            $lead->assignee?->loadMissing('role');
            $assignmentHistory = $lead->assignments;

            // e.g. an Account Manager the lead was reassigned away
            // from: no pricing decisions (or their reasons).
            if (!$canViewPricing) {
                $assignmentHistory = $assignmentHistory
                    ->reject(fn ($entry) => in_array($entry->action, LeadAssignment::PRICING_ACTIONS, true))
                    ->values();
            }
        }

        if ($canViewPricing && $lead->currentPricing) {
            $lead->currentPricing->loadMissing('reviewer.role');
        }

        LeadLogger::leadViewed($lead);

        return view(
            'leads.show',
            compact(
                'lead', 'suppliers',
                'canSeeAssignment', 'canAssign', 'accountManagers',
                'canSeeWorkflow', 'canViewPricing', 'canUpdateStatus',
                'assignmentHistory',
                'showStaging', 'canUpdateStage', 'stageAe', 'lastStage', 'stageOptions', 'stageHistory', 'lenders', 'canViewLenderCalculator', 'canUseLenderCalculator', 'lenderEligibility', 'eligibleLenderIds',
                'canViewNextReviews', 'canAddNextReview', 'nextReviews',
                'assignViaStage',
                'canSetDraftStage', 'aeAtSubmission',
                'sentBack', 'isSentBackToMe',
                'canViewContracts', 'canUploadContract', 'contractDocuments',
                'canViewVoiceLogs', 'canUploadVoiceLog', 'voiceLogs',
                'canViewApplicants', 'canEditApplicants', 'applicants',
                'canViewLogs', 'hideFromAe',
                'canViewReminders', 'canAddReminder',
                'showStagingCard'
            )
        );
    }

    /**
     * Assign a published lead to an Account Manager (or reassign it
     * to another one). Sets assigned_to and moves the lead to With
     * Account Manager, then notifies the Account Manager (dashboard
     * bell + email). See LeadWorkflowService for the rules.
     */
    public function assign(Request $request, Lead $lead)
    {
        $this->authorize('assign', $lead);

        $validated = $request->validate([
            'account_manager_id' => ['required', 'integer'],
        ], [
            'account_manager_id.required' => $lead->relabel('Please select an Account Manager.'),
            'account_manager_id.integer' => 'Please select a valid ' . $lead->amLabel() . '.',
        ]);

        $assigner = Auth::user();
        $reassigning = $lead->account_manager_id !== null || $lead->assigned_to !== null;

        [$lead, $am, $changed] = $this->workflow->assignToAccountManager($lead, (int) $validated['account_manager_id'], $assigner);

        return response()->json([
            'success' => true,
            'changed' => $changed,
            'message' => match (true) {
                !$changed => "Lead #{$lead->display_id} is already assigned to {$am->name}.",
                $reassigning => "Lead #{$lead->display_id} reassigned to {$am->name}.",
                default => "Lead #{$lead->display_id} assigned to {$am->name}.",
            },
            'status' => $lead->status,
            'status_label' => $lead->status_label,
            'assigned_to' => [
                'id' => $am->id,
                'name' => $am->name,
                'email' => $am->email,
            ],
            'counts' => $this->scopedLeadCounts($assigner),
        ]);
    }

    /**
     * Account Manager: Hold / Lost / Close, from the one
     * "Update Lead Status" control.
     */
    public function setAccountManagerStatus(Request $request, Lead $lead)
    {
        $this->authorize('updateWorkflowStatus', $lead);

        $validated = $request->validate([
            'status' => ['required', Rule::in([Lead::STATUS_HOLD, Lead::STATUS_LOST, Lead::STATUS_CLOSED])],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:status,' . Lead::STATUS_LOST],
        ], [
            'status.required' => 'Please choose Hold, Lost or Close.',
            'status.in' => 'Please choose Hold, Lost or Close.',
            'note.required_if' => 'Please enter the reason this lead was lost.',
        ]);

        $lead = $this->workflow->setAccountManagerStatus($lead, Auth::user(), $validated['status'], $validated['note'] ?? null);

        return $this->workflowResponse($lead, match ($lead->status) {
            Lead::STATUS_HOLD => "Lead #{$lead->display_id} put on hold.",
            Lead::STATUS_LOST => "Lead #{$lead->display_id} marked as lost.",
            default => "Lead #{$lead->display_id} closed.",
        });
    }

    /**
     * Lead Staging: set the lead's status to one of the stages. See
     * LeadWorkflowService::setStage() for the rules.
     */
    public function setStage(Request $request, Lead $lead)
    {
        $this->authorize('updateStage', $lead);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Lead::stageStatuses())],
            'note' => ['required', 'string', 'max:1000'],
            // The Assign to AM modal: assign this Account Manager too.
            // Assign to AM itself is never set without one.
            'account_manager_id' => ['nullable', 'integer', 'required_if:status,' . implode(',', Lead::ASSIGN_STAGES)],
            // Contract Live: CSD and CED, both required.
            'contract_start_date' => ['nullable', 'required_if:status,' . Lead::STATUS_CONTRACT_LIVE, 'date'],
            // CED can't be in the past (CSD can - the contract may have started already).
            'contract_end_date' => ['nullable', 'required_if:status,' . Lead::STATUS_CONTRACT_LIVE, 'date', 'after_or_equal:today', 'after:contract_start_date'],
            // NFS Submitted: the lenders it went to.
            'lender_ids' => ['nullable', 'required_if:status,' . Lead::STATUS_SUBMITTED_TO_LENDERS, 'array'],
            'lender_ids.*' => ['integer', 'exists:lenders,id'],
            // NFS Funded: every funding detail.
            'funded_date' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'date', 'before_or_equal:today'],
            'funded_amount' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'numeric', 'gt:0', 'max:9999999999'],
            'payback_amount' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'numeric', 'gt:0', 'max:9999999999'],
            'loan_term_months' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'integer', 'min:1', 'max:600'],
            'split_percent' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'numeric', 'min:0', 'max:100'],
            'funded_lender_id' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'integer', 'exists:lenders,id'],
            'expected_renewal_date' => ['nullable', 'required_if:status,' . Lead::STATUS_FUNDED, 'date', 'after:funded_date'],
        ], [
            'lender_ids.required_if' => 'Please choose the lenders the application was submitted to.',
            'lender_ids.*.exists' => 'Please choose lenders from the list.',
            'funded_date.required_if' => 'Please enter the date funded.',
            'funded_date.before_or_equal' => 'The date funded cannot be in the future.',
            'funded_amount.required_if' => 'Please enter the amount funded.',
            'funded_amount.gt' => 'The amount funded must be more than 0.',
            'payback_amount.required_if' => 'Please enter the payback amount.',
            'payback_amount.gt' => 'The payback amount must be more than 0.',
            'loan_term_months.required_if' => 'Please enter the loan term (months).',
            'loan_term_months.integer' => 'The loan term must be a whole number of months.',
            'split_percent.required_if' => 'Please enter the split %.',
            'split_percent.max' => 'The split % cannot be more than 100.',
            'funded_lender_id.required_if' => 'Please choose the lender.',
            'funded_lender_id.exists' => 'Please choose a lender from the list.',
            'expected_renewal_date.required_if' => 'Please enter the expected renewal date.',
            'expected_renewal_date.after' => 'The expected renewal date must be after the date funded.',
            'status.required' => 'Please choose a stage.',
            'contract_start_date.required_if' => 'Please enter the Contract Start Date (CSD).',
            'contract_start_date.date' => 'Please enter a valid Contract Start Date (CSD).',
            'contract_end_date.required_if' => 'Please enter the Contract End Date (CED).',
            'contract_end_date.date' => 'Please enter a valid Contract End Date (CED).',
            'contract_end_date.after_or_equal' => 'The Contract End Date (CED) cannot be in the past.',
            'contract_end_date.after' => 'The Contract End Date (CED) must be after the Contract Start Date (CSD).',
            'status.in' => 'Please choose a valid stage.',
            'note.required' => in_array($request->input('status'), Lead::SEND_BACK_STAGES, true)
                ? 'Please enter the information the AE needs to provide.'
                : 'Please enter the stage notes.',
            'account_manager_id.required_if' => $lead->relabel('Please select an Account Manager.'),
            'account_manager_id.integer' => 'Please select a valid ' . $lead->amLabel() . '.',
        ]);

        if (filled($validated['account_manager_id'] ?? null)) {
            return $this->setStageAndAssign($lead, $validated);
        }

        [$lead, $changed] = $this->workflow->setStage($lead, Auth::user(), $validated['status'], $validated['note'] ?? null, [
            'start' => $validated['contract_start_date'] ?? null,
            'end' => $validated['contract_end_date'] ?? null,
        ], Arr::only($validated, ['lender_ids', ...LeadWorkflowService::FUNDED_FIELDS]));

        $ae = $lead->aeCreator();

        return response()->json([
            'success' => true,
            'changed' => $changed,
            'message' => match (true) {
                !$changed => "Lead #{$lead->display_id} is already at {$lead->status_label}.",
                $lead->isReturnedToAe() && $ae && $ae->id !== Auth::id() => "Lead #{$lead->display_id} sent back to {$ae->name} ({$lead->status_label}).",
                default => "Lead #{$lead->display_id} stage changed to {$lead->status_label}.",
            },
            'status' => $lead->status,
            'status_label' => $lead->status_label,
        ]);
    }

    /** setStage() with an Account Manager - the Assign to AM modal. */
    private function setStageAndAssign(Lead $lead, array $validated)
    {
        $this->authorize('assign', $lead);

        $actor = Auth::user();

        [$lead, $am, $stageChanged, $assigned] = $this->workflow->setStageAndAssign(
            $lead, $actor, $validated['status'], $validated['note'], (int) $validated['account_manager_id']
        );

        return response()->json([
            'success' => true,
            'changed' => $stageChanged || $assigned,
            'message' => match (true) {
                $stageChanged && $assigned => "Lead #{$lead->display_id} moved to {$lead->status_label} and assigned to {$am->name}.",
                $assigned => "Lead #{$lead->display_id} assigned to {$am->name}.",
                $stageChanged => "Lead #{$lead->display_id} moved to {$lead->status_label} - it was already with {$am->name}.",
                default => "Lead #{$lead->display_id} is already at {$lead->status_label} with {$am->name}.",
            },
            'status' => $lead->status,
            'status_label' => $lead->status_label,
            'assigned_to' => ['id' => $am->id, 'name' => $am->name, 'email' => $am->email],
            'counts' => $this->scopedLeadCounts($actor),
        ]);
    }

    /**
     * The Lead Stages dropdown for $user: group => [value => [label,
     * disabled]]. A draft offers the Save dialog's three stages.
     * Otherwise their role's stages (Lead::stageGroupsFor()); Admin /
     * Super Admin and an AE also see the draft stages, disabled - a
     * submitted lead can't go back to them. The lead's current stage is
     * always listed, disabled when $user can't pick it, so everyone
     * sees where the lead is.
     *
     * @return array<string, array<string, array{label: string, disabled: bool}>>
     */
    private function stageOptions(Lead $lead, User $user): array
    {
        if ($lead->isDraft()) {
            $groups = ['Lead' => collect(Lead::saveStages($user, (int) $lead->product_id))
                ->map(fn ($label) => ['label' => $label, 'disabled' => false])
                ->all()];

            // Its draft stage, when this role isn't offered it (or it was deleted).
            if ($lead->draft_stage && !isset($groups['Lead'][$lead->draft_stage]) && Lead::isDraftStage($lead->draft_stage)) {
                $groups = ['Current Stage' => [$lead->draft_stage => ['label' => $lead->status_label, 'disabled' => true]]] + $groups;
            }

            return $groups;
        }

        $groups = [];

        foreach (Lead::stageGroupsFor($user, (int) $lead->product_id) as $group => $stages) {
            if ($group === 'Lead' && ($user->isAdminOrAbove() || $user->isAe())) {
                foreach (Lead::draftStages(null, (int) $lead->product_id) as $value => $label) {
                    $groups[$group][$value] = ['label' => $label, 'disabled' => true];
                }
            }

            foreach ($stages as $value => $label) {
                $groups[$group][$value] = ['label' => $label, 'disabled' => false];
            }
        }

        $listed = collect($groups)->flatMap(fn ($stages) => array_keys($stages))->all();

        if ($lead->isStaged() && !in_array($lead->status, $listed, true)) {
            $groups = ['Current Stage' => [$lead->status => ['label' => $lead->status_label, 'disabled' => true]]] + $groups;
        }

        return $groups;
    }

    private function workflowResponse(Lead $lead, string $message)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'status' => $lead->status,
            'status_label' => $lead->status_label,
            'assigned_to' => $lead->assigned_to,
        ]);
    }

    // Redesigned Lead Show page (UI/UX preview). Same data as show(),
    // rendered by a separate view - leads.show / show() are untouched.
    // public function show2(Lead $lead)
    // {

    //     $lead->load('product', 'creator');

    //     LeadLogger::leadViewed($lead);

    //     return view(
    //         'leads.show2',
    //         compact('lead')
    //     );
    // }
    /**
     * A draft can only be deleted by its creator, a published lead
     * only by Admin / Super Admin - see LeadPolicy::delete().
     */
    public function destroy(Request $request, Lead $lead)
    {
        if (Auth::user()->cannot('delete', $lead)) {
            abort(403, 'You are not allowed to delete this lead.');
        }

        $lead->delete();

        $message = "Lead #{$lead->display_id} deleted.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('leads.index')
            ->with('success', $message);
    }
    public function storeReminder(Request $request, Lead $lead)
    {
        $this->authorize('view', $lead);

        // An AE's reminders come from the Save dialog (Call Back / Awaiting
        // Additional Information - saveFormExtras()), never from here.
        if (Auth::user()->isAe()) {
            abort(403, 'You are not allowed to add reminders.');
        }

        $noteLead = $lead;
        $noteRequired = $lead->requiresReminderNote();

        $validated = $request->validate([
            'reminder_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'reminder_time' => [
                'required',
                'date_format:H:i',
            ],

            'note' => [
                $noteRequired ? 'required' : 'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'reminder_date.required' => 'Please select a reminder date.',
            'reminder_date.date' => 'Please enter a valid reminder date.',
            'reminder_date.after_or_equal' => 'Reminder date cannot be in the past.',
            'reminder_time.required' => 'Please select a reminder time.',
            'reminder_time.date_format' => 'Please enter a valid reminder time.',
            'note.required' => self::reminderNoteRequiredMessage($noteLead),
        ]);

        $validated['lead_id'] = $lead->id;
        $validated['created_by'] = Auth::id();

        $reminder = LeadReminder::create($validated);

        LeadLogger::reminderCreated($lead, $reminder);

        // The show2 page submits this via fetch() so it can show a
        // toast instead of a full page reload; a plain form POST
        // (no JS) still falls back to the classic redirect below.
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'reminder' => $reminder->load('creator:id,name'),
                'message' => 'Reminder added successfully.',
            ]);
        }

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', 'Reminder added successfully.');
    }
    public function reminders(Lead $lead)
    {
        $this->authorize('view', $lead);

        if (Auth::user()->isAe() && !$lead->requiresReminderNote()) {
            return response()->json([]);
        }

        $reminders = $lead->reminders()
            ->with('creator')
            ->orderBy('reminder_date')
            ->orderBy('reminder_time')
            ->get();

        return response()->json($reminders);
    }
    public function logs(Lead $lead)
    {
        $this->authorize('viewLogs', $lead);

        $logs = $lead->logs()->with('user:id,name');

        // Pricing entries name the supplier and carry the rates /
        // values and decline reasons - only for those who can see
        // the lead's pricing.
        if (Auth::user()->cannot('viewPricing', $lead)) {
            $logs->where(function ($q) {
                $q->whereNull('module')->orWhere('module', '!=', 'pricing');
            });
        }

        // Entries written before NFS renamed the roles read the same as new ones.
        $logs = $logs->get()->each(fn ($log) => $log->description = $lead->relabel($log->description));

        return response()->json($logs);
    }

    public function destroyReminder(LeadReminder $reminder)
    {
        if (!$this->canManageReminder($reminder)) {
            abort(403, 'You are not allowed to delete this reminder.');
        }

        LeadLogger::reminderDeleted($reminder);

        $reminder->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reminder deleted successfully.',
        ]);
    }

    /**
     * Update a reminder's date/time/note. Owner, or Admin / Super
     * Admin - same rules as storeReminder() for the fields
     * themselves, same ownership convention as the rest of this
     * controller (see destroy(), edit()) for who may act.
     */
    public function updateReminder(Request $request, LeadReminder $reminder)
    {
        if (!$this->canManageReminder($reminder)) {
            abort(403, 'You are not allowed to edit this reminder.');
        }

        $noteLead = $reminder->lead;
        $noteRequired = $noteLead->requiresReminderNote();

        $validated = $request->validate([
            'reminder_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'reminder_time' => [
                'required',
                'date_format:H:i',
            ],

            'note' => [
                $noteRequired ? 'required' : 'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'reminder_date.required' => 'Please select a reminder date.',
            'reminder_date.date' => 'Please enter a valid reminder date.',
            'reminder_date.after_or_equal' => 'Reminder date cannot be in the past.',
            'reminder_time.required' => 'Please select a reminder time.',
            'reminder_time.date_format' => 'Please enter a valid reminder time.',
            'note.required' => self::reminderNoteRequiredMessage($noteLead),
        ]);

        $reminder->update($validated);

        return response()->json([
            'success' => true,
            'reminder' => $reminder->fresh()->load('creator:id,name'),
            'message' => 'Reminder updated successfully.',
        ]);
    }

    private static function reminderNoteRequiredMessage(Lead $lead): string
    {
        return "Please enter the reminder notes - they're required while the lead is at {$lead->status_label}.";
    }

    /**
     * Owner of the reminder, or Admin / Super Admin - and only while
     * they can still see the lead it belongs to.
     */
    private function canManageReminder(LeadReminder $reminder): bool
    {
        if (!$reminder->lead || Auth::user()->cannot('view', $reminder->lead)) {
            return false;
        }

        // Reminders are view-only for an AE (see show()).
        if (Auth::user()->isAe()) {
            return false;
        }

        if ((int) $reminder->created_by === Auth::id()) {
            return true;
        }

        return Auth::user()->isAdminOrAbove();
    }

    /**
     * An AE sees a lead's reminders only while it's at Call Back /
     * Awaiting Additional Information and has at least one set.
     */
    private function aeCanViewReminders(Lead $lead): bool
    {
        return $lead->requiresReminderNote() && $lead->reminders()->exists();
    }
}

<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadLog;
use App\Models\LeadPricing;
use App\Models\LeadReminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Single write path for every Lead-related audit log entry.
 *
 * Used by LeadObserver (automatic Lead create/update/delete/restore
 * logging) and by controllers (for actions that don't map to a plain
 * Eloquent lifecycle event: viewing a lead, and note/document/reminder
 * actions on their own small controllers).
 */
class LeadLogger
{
    /**
     * Core writer. Every other method on this class ends up calling
     * this one, so this is the only place that actually inserts a
     * lead_logs row.
     */
    public static function log(
        Lead $lead,
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?array $changes = null
    ): LeadLog {
        $user = Auth::user();

        return LeadLog::create([
            'lead_id' => $lead->id,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'module' => $module,
            // NFS calls the Account Manager / Executive Funding Manager / Specialist.
            'description' => $lead->relabel($description),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->id,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }

    // ------------------------------------------------------------
    // Lead
    // ------------------------------------------------------------

    public static function leadCreated(Lead $lead): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'lead_created',
            'lead',
            "{$name} created Lead #{$lead->display_id}."
        );
    }

    /**
     * $changes: ['field' => ['old' => ..., 'new' => ...], ...] - already
     * excludes noise columns (see LeadObserver::updated()).
     */
    public static function leadUpdated(Lead $lead, array $changes): void
    {
        if (empty($changes)) {
            return;
        }

        // Workflow transitions (assign, start process, move to an
        // Account Manager, send back, close) are logged explicitly
        // by the methods below with who did what to whom - don't add
        // a second, less useful generic entry for them.
        if (array_intersect(['assigned_to', 'process_started_at', 'closed_at', 'hold_at', 'lost_at'], array_keys($changes))) {
            return;
        }

        $name = static::actorName();

        if (array_key_exists('status', $changes)) {
            $old = $changes['status']['old'] ? Lead::statusLabel($changes['status']['old']) : '-';
            $new = $changes['status']['new'] ? Lead::statusLabel($changes['status']['new']) : '-';

            static::log(
                $lead,
                'lead_status_changed',
                'lead',
                "{$name} changed Lead #{$lead->display_id} status from {$old} to {$new}.",
                null,
                $changes
            );

            return;
        }

        $fields = collect(array_keys($changes))
            ->map(fn ($field) => ucwords(str_replace('_', ' ', $field)))
            ->implode(', ');

        static::log(
            $lead,
            'lead_updated',
            'lead',
            "{$name} updated Lead #{$lead->display_id} ({$fields}).",
            null,
            $changes
        );
    }

    /**
     * $previousOwner is null for a first assignment.
     */
    public static function leadAssigned(Lead $lead, User $accountManager, ?User $previousOwner = null): void
    {
        $name = static::actorName();

        $description = $previousOwner
            ? "{$name} reassigned Lead #{$lead->display_id} from {$previousOwner->name} to Account Manager {$accountManager->name}."
            : "{$name} assigned Lead #{$lead->display_id} to Account Manager {$accountManager->name}.";

        static::log(
            $lead,
            'lead_assigned',
            'lead',
            $description,
            null,
            [
                'assigned_to' => [
                    'old' => $previousOwner?->name,
                    'new' => $accountManager->name,
                ],
            ]
        );
    }

    /**
     * A CSV import named an eligible Account Manager in "User Name" -
     * remembered on the lead until it can actually be assigned (once
     * it is published).
     */
    public static function intendedAccountManagerSet(Lead $lead, User $accountManager): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'intended_account_manager_set',
            'lead',
            "{$name} imported Lead #{$lead->display_id} for Account Manager {$accountManager->name}. It is assigned to them automatically when published.",
            null,
            ['intended_account_manager' => ['old' => null, 'new' => $accountManager->name]]
        );
    }

    /**
     * The imported lead became assignable, but its intended Account
     * Manager no longer qualifies (inactive, role changed, product
     * access removed) - left Open for MIS to assign by hand.
     */
    public static function intendedAccountManagerDropped(Lead $lead, ?User $accountManager): void
    {
        $who = $accountManager?->name ?? 'the imported Account Manager';

        static::log(
            $lead,
            'intended_account_manager_dropped',
            'lead',
            "Lead #{$lead->display_id} could not be assigned automatically to {$who} - they are no longer an active Account Manager for this product. Please assign it manually.",
            null,
            ['intended_account_manager' => ['old' => $accountManager?->name, 'new' => null]]
        );
    }

    /**
     * The Account Manager's Hold / Lost / Close.
     * $status is the new stored status; $fromStatus what it was.
     */
    public static function leadStatusSetByAccountManager(Lead $lead, User $accountManager, string $status, string $fromStatus, ?string $note = null): void
    {
        [$action, $verb] = match ($status) {
            Lead::STATUS_HOLD => ['lead_on_hold', 'put'],
            Lead::STATUS_LOST => ['lead_lost', 'marked'],
            default => ['lead_closed', 'closed'],
        };

        $sentence = match ($status) {
            Lead::STATUS_HOLD => "{$accountManager->name} put Lead #{$lead->display_id} on hold.",
            Lead::STATUS_LOST => "{$accountManager->name} marked Lead #{$lead->display_id} as lost.",
            default => "{$accountManager->name} closed Lead #{$lead->display_id}.",
        };

        static::log(
            $lead,
            $action,
            'lead',
            $sentence . static::noteSuffix($note),
            null,
            ['status' => ['old' => $fromStatus, 'new' => $status]]
        );
    }

    /**
     * A Lead Staging change. $fromStatus / $stage are stored values.
     */
    public static function leadStageChanged(Lead $lead, User $actor, string $fromStatus, string $stage, ?string $note = null): void
    {
        $from = Lead::statusLabel($fromStatus);
        $to = Lead::statusLabel($stage);

        static::log(
            $lead,
            'lead_stage_changed',
            'lead',
            "{$actor->name} changed Lead #{$lead->display_id} status from {$from} to {$to}." . static::noteSuffix($note),
            null,
            ['status' => ['old' => $fromStatus, 'new' => $stage]]
        );
    }

    /**
     * One upload of contract documents (one or more files).
     *
     * @param array<int, \App\Models\LeadDocument> $documents
     */
    public static function contractsUploaded(Lead $lead, array $documents): void
    {
        $name = static::actorName();
        $files = implode(', ', array_map(fn ($document) => $document->original_name, $documents));

        static::log(
            $lead,
            'contract_uploaded',
            'contract',
            count($documents) === 1
                ? "{$name} uploaded contract {$files} to Lead #{$lead->display_id}."
                : "{$name} uploaded " . count($documents) . " contracts to Lead #{$lead->display_id}: {$files}."
        );
    }

    /**
     * One or more recordings uploaded to the Voice Log section (NFS).
     *
     * @param array<int, \App\Models\LeadVoiceLog> $voiceLogs
     */
    public static function voiceLogsUploaded(Lead $lead, array $voiceLogs): void
    {
        $name = static::actorName();
        $files = implode(', ', array_map(fn ($voiceLog) => $voiceLog->original_name, $voiceLogs));

        static::log(
            $lead,
            'voice_log_uploaded',
            'voice_log',
            count($voiceLogs) === 1
                ? "{$name} uploaded voice log {$files} to Lead #{$lead->display_id}."
                : "{$name} uploaded " . count($voiceLogs) . " voice logs to Lead #{$lead->display_id}: {$files}."
        );
    }

    /**
     * Applicant & Address Details (NFS) saved.
     */
    public static function applicantsUpdated(Lead $lead, int $others): void
    {
        $name = static::actorName();
        $people = $others === 0 ? '' : ' (' . $others . ' other owner' . ($others === 1 ? '' : 's') . ' / director' . ($others === 1 ? '' : 's') . ')';

        static::log(
            $lead,
            'applicants_updated',
            'applicants',
            "{$name} updated the applicant & address details of Lead #{$lead->display_id}{$people}."
        );
    }

    /**
     * NFS: MIS sent an Open lead back to its Funding Specialist as not
     * qualified.
     */
    public static function leadNotQualified(Lead $lead, User $ae, string $note): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'lead_not_qualified',
            'workflow',
            "{$name} marked Lead #{$lead->display_id} as not qualified and sent it back to Account Executive {$ae->name}. Reason: " . trim($note)
        );
    }

    /**
     * NFS: the Funding Specialist resubmitted a lead sent back to them.
     */
    public static function leadResubmitted(Lead $lead, ?string $note): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'lead_resubmitted',
            'workflow',
            "{$name} resubmitted Lead #{$lead->display_id} to MIS." . (filled($note) ? ' Note: ' . trim($note) : '')
        );
    }

    /**
     * The AE added to Notes & Documents while the lead was Sent back
     * to AE, but the MIS user who sent it back can't be told (deleted
     * / deactivated, or no record of who it was).
     */
    public static function aeResponseNotDelivered(Lead $lead, User $ae, ?User $sender): void
    {
        $who = $sender ? $sender->name : 'the user who sent it back';

        static::log(
            $lead,
            'ae_response_not_notified',
            'lead',
            "{$ae->name} updated Lead #{$lead->display_id} while it was at {$lead->status_label}, but {$who} could not be notified (no longer active)."
        );
    }

    private static function noteSuffix(?string $note): string
    {
        return filled($note) ? ' Note: ' . trim($note) : '';
    }

    public static function leadDeleted(Lead $lead): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'lead_deleted',
            'lead',
            "{$name} deleted Lead #{$lead->display_id}."
        );
    }

    public static function leadRestored(Lead $lead): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'lead_restored',
            'lead',
            "{$name} restored Lead #{$lead->display_id}."
        );
    }

    /**
     * At most one "viewed" entry per user per lead per day, so opening
     * a lead repeatedly through the day doesn't flood the log.
     */
    public static function leadViewed(Lead $lead): void
    {
        $user = Auth::user();

        if (!$user) {
            return;
        }

        $alreadyLoggedToday = LeadLog::where('lead_id', $lead->id)
            ->where('user_id', $user->id)
            ->where('action', 'lead_viewed')
            ->whereDate('created_at', now()->toDateString())
            ->exists();

        if ($alreadyLoggedToday) {
            return;
        }

        static::log(
            $lead,
            'lead_viewed',
            'lead',
            "{$user->name} viewed Lead #{$lead->display_id}."
        );
    }

    // ------------------------------------------------------------
    // Notes / Documents (both live on LeadActivity - a row is a
    // "note" if it has content, a "document" if it has a file, and
    // can be both at once)
    // ------------------------------------------------------------

    public static function activityCreated(Lead $lead, LeadActivity $activity): void
    {
        $name = static::actorName();

        $hasNote = filled($activity->content);
        $hasFile = filled($activity->file_path);

        if ($hasNote && $hasFile) {
            $module = 'note';
            $action = 'note_created';
            $description = "{$name} added a note with attachment {$activity->original_name} to Lead #{$lead->display_id}.";
        } elseif ($hasFile) {
            $module = 'document';
            $action = 'document_uploaded';
            $type = $activity->document_type_label ? " ({$activity->document_type_label})" : '';
            $description = "{$name} uploaded {$activity->original_name}{$type} to Lead #{$lead->display_id}.";
        } else {
            $module = 'note';
            $action = 'note_created';
            $description = "{$name} added a note to Lead #{$lead->display_id}.";
        }

        static::log($lead, $action, $module, $description, $activity);
    }

    public static function activityUpdated(LeadActivity $activity): void
    {
        $name = static::actorName();
        $lead = $activity->lead;

        static::log(
            $lead,
            'note_updated',
            'note',
            "{$name} updated a note on Lead #{$lead->display_id}.",
            $activity
        );
    }

    public static function activityDeleted(LeadActivity $activity): void
    {
        $name = static::actorName();
        $lead = $activity->lead;

        $hasNote = filled($activity->content);
        $hasFile = filled($activity->file_path);

        if ($hasNote && $hasFile) {
            $module = 'note';
            $action = 'note_deleted';
            $description = "{$name} deleted a note and attachment {$activity->original_name} from Lead #{$lead->display_id}.";
        } elseif ($hasFile) {
            $module = 'document';
            $action = 'document_deleted';
            $description = "{$name} deleted the document {$activity->original_name} from Lead #{$lead->display_id}.";
        } else {
            $module = 'note';
            $action = 'note_deleted';
            $description = "{$name} deleted a note from Lead #{$lead->display_id}.";
        }

        static::log($lead, $action, $module, $description, $activity, [
            'content' => $activity->content,
            'original_name' => $activity->original_name,
        ]);
    }

    // ------------------------------------------------------------
    // Reminders
    // ------------------------------------------------------------

    public static function reminderCreated(Lead $lead, LeadReminder $reminder): void
    {
        $name = static::actorName();
        $when = static::formatReminderWhen($reminder);

        static::log(
            $lead,
            'reminder_created',
            'reminder',
            "{$name} added a reminder for Lead #{$lead->display_id} ({$when}).",
            $reminder
        );
    }

    public static function reminderDeleted(LeadReminder $reminder): void
    {
        $name = static::actorName();
        $lead = $reminder->lead;
        $when = static::formatReminderWhen($reminder);

        static::log(
            $lead,
            'reminder_deleted',
            'reminder',
            "{$name} deleted a reminder ({$when}) from Lead #{$lead->display_id}.",
            $reminder,
            ['note' => $reminder->note]
        );
    }

    // ------------------------------------------------------------
    // Pricing
    // ------------------------------------------------------------

    public static function pricingCreated(Lead $lead, LeadPricing $pricing): void
    {
        $name = static::actorName();

        static::log(
            $lead,
            'pricing_created',
            'pricing',
            "{$name} added {$pricing->status} pricing for Lead #{$lead->display_id} ({$pricing->supplier->name}).",
            $pricing
        );
    }

    public static function pricingUpdated(LeadPricing $pricing, array $changes): void
    {
        if (empty($changes)) {
            return;
        }

        $name = static::actorName();
        $lead = $pricing->lead;

        if (array_key_exists('status', $changes) && $changes['status']['new'] === 'published') {
            static::log(
                $lead,
                'pricing_published',
                'pricing',
                "{$name} published pricing for Lead #{$lead->display_id} ({$pricing->supplier->name}).",
                $pricing,
                $changes
            );

            return;
        }

        static::log(
            $lead,
            'pricing_updated',
            'pricing',
            "{$name} updated pricing for Lead #{$lead->display_id} ({$pricing->supplier->name}).",
            $pricing,
            $changes
        );
    }

    /**
     * Newly published pricing gone back to the Account Manager who
     * holds the lead, for review.
     */
    public static function pricingResubmitted(Lead $lead, LeadPricing $pricing, ?User $actor, User $accountManager): void
    {
        $name = $actor?->name ?? 'System';

        static::log(
            $lead,
            'pricing_resubmitted',
            'pricing',
            "{$name} published updated pricing for Lead #{$lead->display_id} ({$pricing->supplier->name}) - sent to Account Manager {$accountManager->name} for review.",
            $pricing
        );
    }

    /**
     * The lead's first pricing, published while it is already with
     * its Account Manager (it was assigned before pricing existed).
     */
    public static function pricingPublishedToAccountManager(Lead $lead, LeadPricing $pricing, ?User $actor, User $accountManager): void
    {
        $name = $actor?->name ?? 'System';

        static::log(
            $lead,
            'pricing_published',
            'pricing',
            "{$name} published pricing for Lead #{$lead->display_id} ({$pricing->supplier->name}) - sent to Account Manager {$accountManager->name} for review.",
            $pricing
        );
    }

    public static function pricingDeleted(LeadPricing $pricing): void
    {
        $name = static::actorName();
        $lead = $pricing->lead;

        static::log(
            $lead,
            'pricing_deleted',
            'pricing',
            "{$name} deleted {$pricing->status} pricing from Lead #{$lead->display_id} ({$pricing->supplier->name}).",
            $pricing,
            ['annual_spend' => (string) $pricing->annual_spend]
        );
    }

    private static function formatReminderWhen(LeadReminder $reminder): string
    {
        $date = optional($reminder->reminder_date)->format('d M Y') ?? '-';
        $time = $reminder->reminder_time ? substr($reminder->reminder_time, 0, 5) : '';

        return trim("{$date} {$time}");
    }

    private static function actorName(): string
    {
        return Auth::user()?->name ?? 'Someone';
    }
}

<?php

namespace App\Services;

use App\Models\Lead;
use App\Notifications\ContractRenewalReminderNotification;
use Illuminate\Support\Facades\Log;

/**
 * The Contract Renewal Reminder: 6 months before a lead's Contract End
 * Date (CED) its Account Manager is told, by email and in the portal,
 * to start the renewal. Run daily by the scheduler (routes/console.php).
 *
 * Sent once per contract (leads.renewal_reminder_sent_at, cleared when
 * the dates change). A CED entered with under 6 months to go is
 * reminded on the next run. Skipped: Lost leads, CEDs already passed,
 * and leads with no active Account Manager - those are picked up once
 * one is assigned.
 */
class ContractRenewalReminderService
{
    public const MONTHS_BEFORE = 6;

    /** @return int reminders sent */
    public function sendDue(): int
    {
        $today = now()->startOfDay();
        $sent = 0;

        Lead::query()
            ->whereNotNull('contract_end_date')
            ->whereNull('renewal_reminder_sent_at')
            ->whereDate('contract_end_date', '>=', $today->toDateString())
            ->whereDate('contract_end_date', '<=', $today->copy()->addMonthsNoOverflow(self::MONTHS_BEFORE)->toDateString())
            ->where('status', '!=', Lead::STATUS_LOST)
            ->whereNotNull('account_manager_id')
            ->with(['accountManager', 'product'])
            ->chunkById(100, function ($leads) use (&$sent) {
                foreach ($leads as $lead) {
                    $am = $lead->accountManager;

                    if (!$am || $am->trashed() || (int) $am->status !== 1) {
                        continue;
                    }

                    try {
                        $am->notify(new ContractRenewalReminderNotification($lead));
                    } catch (\Throwable $e) {
                        // The in-app notification is stored first; a mail
                        // failure is logged, not retried daily.
                        Log::error('Contract renewal reminder failed', ['lead_id' => $lead->id, 'error' => $e->getMessage()]);
                    }

                    $lead->updateQuietly(['renewal_reminder_sent_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }
}

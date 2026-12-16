<?php

namespace App\Services;

use App\Models\LeadNextReview;
use App\Notifications\NextReviewReminderNotification;
use Illuminate\Support\Facades\Log;

/**
 * Next Review Period (NFS): on each entry's review date the user who
 * set it is reminded, by email and in the portal, to look at the lead
 * again. Run daily by the scheduler (routes/console.php).
 *
 * Sent once per entry (reminded_at). A day the scheduler missed is
 * caught up on the next run. When the user who set it can no longer be
 * told (deleted / inactive), the lead's Account Manager is told
 * instead; with neither, nothing is sent and it's logged.
 */
class NextReviewReminderService
{
    /** @return int reminders sent */
    public function sendDue(): int
    {
        $sent = 0;

        LeadNextReview::query()
            ->whereNull('reminded_at')
            ->whereDate('review_date', '<=', now()->toDateString())
            ->whereHas('lead')
            ->with(['lead.product', 'lead.accountManager', 'creator'])
            ->chunkById(100, function ($reviews) use (&$sent) {
                foreach ($reviews as $review) {
                    $recipient = collect([$review->creator, $review->lead->accountManager])
                        ->first(fn ($user) => $user && !$user->trashed() && (int) $user->status === 1);

                    if ($recipient) {
                        try {
                            $recipient->notify(new NextReviewReminderNotification($review));
                            $sent++;
                        } catch (\Throwable $e) {
                            // The in-app notification is stored first; a mail
                            // failure is logged, not retried daily.
                            Log::error('Next review reminder failed', ['review_id' => $review->id, 'error' => $e->getMessage()]);
                        }
                    } else {
                        Log::warning('Next review reminder not sent - nobody to tell', ['review_id' => $review->id]);
                    }

                    $review->forceFill(['reminded_at' => now()])->saveQuietly();
                }
            });

        return $sent;
    }
}

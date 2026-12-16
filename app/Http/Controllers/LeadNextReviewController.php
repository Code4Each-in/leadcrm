<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadNextReview;
use App\Services\LeadLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

/**
 * Next Review Period (NFS) - its own section on Lead Details. The user
 * enters the date to look at the lead again (and why); on that date
 * they are reminded in the portal and by email
 * (NextReviewReminderService).
 */
class LeadNextReviewController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, Lead $lead)
    {
        $this->authorize('addNextReview', $lead);

        $validated = $request->validate([
            'review_date' => ['required', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'review_date.required' => 'Please choose the next review date.',
            'review_date.date' => 'Please choose a valid date.',
            'review_date.after_or_equal' => 'The next review date cannot be in the past.',
        ]);

        $review = $lead->nextReviews()->create([
            'review_date' => $validated['review_date'],
            'note' => filled($validated['note'] ?? null) ? trim($validated['note']) : null,
            'created_by' => Auth::id(),
        ]);

        LeadLogger::log(
            $lead,
            'next_review_added',
            'next_review',
            Auth::user()->name . " set the Next Review Period of Lead #{$lead->display_id} to {$review->review_date->format('d M Y')}"
                . ($review->note ? ". Note: {$review->note}" : '.'),
            $review
        );

        return response()->json([
            'success' => true,
            'message' => "Next review set for {$review->review_date->format('d M Y')} - you'll be reminded on that day.",
        ]);
    }

    public function destroy(Lead $lead, LeadNextReview $review)
    {
        $this->authorize('deleteNextReview', [$lead, $review]);

        $date = $review->review_date->format('d M Y');
        $review->delete();

        LeadLogger::log(
            $lead,
            'next_review_deleted',
            'next_review',
            Auth::user()->name . " removed the Next Review Period of {$date} from Lead #{$lead->display_id}."
        );

        return response()->json([
            'success' => true,
            'message' => "Next review of {$date} removed.",
        ]);
    }
}

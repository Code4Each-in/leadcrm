<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadWorkflowService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * NFS qualification on Lead Details. MIS reviews an Open lead and its
 * voice log: a qualifying lead is assigned to a Funding Manager (the
 * usual Assign), one that doesn't is sent back to its Funding
 * Specialist with the reason (notQualified()). The Funding Specialist
 * works on it again and resubmits it to MIS (resubmit()).
 */
class LeadQualificationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private LeadWorkflowService $workflow)
    {
    }

    public function notQualified(Request $request, Lead $lead)
    {
        $this->authorize('sendBackNotQualified', $lead);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ], [
            'note.required' => 'Please enter why the lead does not qualify.',
        ]);

        $lead = $this->workflow->sendBackNotQualified($lead, Auth::user(), $validated['note']);
        $ae = $lead->aeCreator();

        return response()->json([
            'success' => true,
            'message' => "Lead #{$lead->display_id} sent back to {$ae?->name} as not qualified.",
            'status' => $lead->status,
            'status_label' => $lead->status_label,
        ]);
    }

    public function resubmit(Request $request, Lead $lead)
    {
        $this->authorize('resubmitToMis', $lead);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $lead = $this->workflow->resubmitToMis($lead, Auth::user(), $validated['note'] ?? null);

        return response()->json([
            'success' => true,
            'message' => "Lead #{$lead->display_id} resubmitted to MIS.",
            'status' => $lead->status,
            'status_label' => $lead->status_label,
        ]);
    }
}

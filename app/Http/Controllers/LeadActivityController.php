<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAssignment;
use App\Services\LeadLogger;
use App\Services\LeadWorkflowService;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeadActivityController extends Controller
{
    use AuthorizesRequests;

    public function index(Lead $lead)
    {
        $this->authorize('view', $lead);

        $activities = $lead->activities()->with('creator:id,name');

        // Pricing approve / decline notes (with the decline reason)
        // are for those who can see the lead's pricing only.
        if (Auth::user()->cannot('viewPricing', $lead)) {
            $activities->where(function ($q) {
                $q->whereNull('workflow_action')
                    ->orWhereNotIn('workflow_action', LeadAssignment::PRICING_ACTIONS);
            });
        }

        // The lead is set on each row (and hidden from the JSON) so the
        // Document Type label can read "Other Documents" on NFS.
        return response()->json(
            $activities->get()->each(fn ($activity) => $activity->setRelation('lead', $lead)->makeHidden('lead'))
        );
    }

    public function store(Request $request, Lead $lead)
    {
        $this->authorize('view', $lead);

        // Every entry is a document of a given type - Other included.
        // Typed notes are no longer added here (any text posted is
        // ignored), except NFS "Other Documents", which needs a
        // description with its document. Workflow notes are written by
        // LeadWorkflowService.
        $needsDescription = LeadActivity::requiresDescription($lead, $request->input('document_type'));

        $request->validate([
            'document_type' => ['required', Rule::in(array_keys(LeadActivity::documentTypesFor($lead)))],
            'file'          => ['required', 'file', 'max:10240'],
            'content'       => [Rule::requiredIf($needsDescription), 'nullable', 'string', 'max:20000'],
        ], [
            'document_type.required' => 'Please select a document type.',
            'document_type.in'       => 'Please select a valid document type.',
            'file.required'          => 'Please choose a document to upload.',
            'content.required'       => 'Please enter the description for Other Documents.',
            'content.max'            => 'The description is too long.',
        ]);

        $content = null;

        if ($needsDescription) {
            $content = HtmlSanitizer::clean($request->input('content'));

            if (HtmlSanitizer::isBlank($content)) {
                throw ValidationException::withMessages([
                    'content' => 'Please enter the description for Other Documents.',
                ]);
            }
        }

        $file = $request->file('file');

        $data = [
            'lead_id'       => $lead->id,
            'created_by'    => Auth::id(),
            'document_type' => $request->input('document_type'),
            'content'       => $content,
            'original_name' => $file->getClientOriginalName(),
            'file_path'     => $file->store('lead-documents/' . $lead->id, 'public'),
            'file_type'     => $file->getClientMimeType(),
            'file_size'     => $file->getSize(),
        ];

        $activity = LeadActivity::create($data);
        $activity->setRelation('lead', $lead)->makeHidden('lead');

        LeadLogger::activityCreated($lead, $activity);

        // The AE answering a "Sent back to AE" - tells the MIS user
        // who sent it back.
        app(LeadWorkflowService::class)->aeAddedActivity($lead, Auth::user());

        return response()->json([
            'success'  => true,
            'activity' => $activity->load('creator:id,name'),
        ]);
    }

    public function update(Request $request, LeadActivity $activity)
    {
        if (!$this->canManage($activity)) {
            return response()->json(['success' => false, 'message' => 'Not allowed.'], 403);
        }

        if (!$activity->isEditableNote()) {
            return response()->json(['success' => false, 'message' => 'Only text notes can be edited.'], 422);
        }

        $request->validate([
            'content' => 'required|string|max:20000',
        ]);

        $content = HtmlSanitizer::clean($request->input('content'));

        if (HtmlSanitizer::isBlank($content)) {
            throw ValidationException::withMessages(['content' => 'Note cannot be empty.']);
        }

        $activity->update(['content' => $content]);
        $activity->makeHidden('lead');

        LeadLogger::activityUpdated($activity);

        return response()->json([
            'success'  => true,
            'activity' => $activity->load('creator:id,name'),
        ]);
    }

    public function destroy(LeadActivity $activity)
    {
        if (!$this->canManage($activity)) {
            return response()->json(['success' => false], 403);
        }

        LeadLogger::activityDeleted($activity);

        if ($activity->file_path) {
            Storage::disk('public')->delete($activity->file_path);
        }

        $activity->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Owner of the note/document, or Admin / Super Admin - and only
     * while they can still see the lead it belongs to.
     */
    private function canManage(LeadActivity $activity): bool
    {
        // Workflow notes (pricing decisions, hold / lost / close) are
        // a permanent record.
        if ($activity->isWorkflowNote()) {
            return false;
        }

        if (!$activity->lead || Auth::user()->cannot('view', $activity->lead)) {
            return false;
        }

        if ((int) $activity->created_by === Auth::id()) {
            return true;
        }

        return Auth::user()->isAdminOrAbove();
    }
}

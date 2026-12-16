<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lenders Qualifying Calculator (NFS) - its own section on Lead
 * Details. The Funding Manager enters the customer's details; they are
 * saved on the lead and every lender is marked eligible or not (see
 * Lender::isEligible()). At the Submitted stage only the eligible
 * lenders can be picked (LeadWorkflowService::setStage()).
 */
class LenderEligibilityController extends Controller
{
    use AuthorizesRequests;

    public function check(Request $request, Lead $lead)
    {
        $this->authorize('useLenderCalculator', $lead);

        $validated = $request->validate([
            'limited_company' => ['required', 'in:yes,no'],
            'monthly_turnover' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'homeowner' => ['required', 'in:yes,no'],
            'trading_months' => ['required', 'integer', 'min:0', 'max:1200'],
        ], [
            'limited_company.required' => 'Please choose whether it is a limited company.',
            'monthly_turnover.required' => 'Please enter the monthly turnover.',
            'homeowner.required' => 'Please choose the homeowner status.',
            'trading_months.required' => 'Please enter the trading months.',
            'trading_months.integer' => 'Trading months must be a whole number.',
        ]);

        $lead->forceFill([
            'calc_limited_company' => $validated['limited_company'] === 'yes',
            'calc_monthly_turnover' => $validated['monthly_turnover'],
            'calc_homeowner' => $validated['homeowner'] === 'yes',
            'calc_trading_months' => (int) $validated['trading_months'],
            'calc_checked_at' => now(),
            'calc_checked_by' => Auth::id(),
        ])->saveQuietly();

        $lenders = $lead->lenderEligibility()->map(fn ($row) => [
            'id' => $row['lender']->id,
            'name' => $row['lender']->name,
            'eligible' => $row['eligible'],
        ]);

        $eligible = $lenders->where('eligible', true)->count();

        LeadLogger::log(
            $lead,
            'lender_calculator_checked',
            'lenders',
            Auth::user()->name . " checked the eligible lenders for Lead #{$lead->display_id} ({$lead->lenderCalculationSummary()}): {$eligible} of {$lenders->count()} eligible."
        );

        return response()->json([
            'lenders' => $lenders->values(),
            'eligible_count' => $eligible,
            'checked_by' => Auth::user()->name,
            'checked_at' => $lead->calc_checked_at->format('d M Y, h:i A'),
            'message' => $eligible === 0
                ? 'No lenders match these details.'
                : $eligible . ' of ' . $lenders->count() . ' lenders are eligible.',
        ]);
    }
}

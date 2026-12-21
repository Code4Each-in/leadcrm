<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Lender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lender Management (Admin / Super Admin) - the lenders an NFS lead can
 * be submitted to and the criteria the Lenders Qualifying Calculator
 * checks them by (Lender::isEligible()): homeowner / limited company
 * required, minimum monthly turnover and minimum trading months.
 *
 * A lender that leads were submitted to or funded by can't be deleted -
 * it's made inactive instead, which takes it out of the calculator and
 * the Submitted / Funded lists while those leads keep its name.
 */
class LenderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['lenders' => $this->rows()]);
        }

        return view('lenders.index');
    }

    public function store(Request $request)
    {
        $validated = $this->validateLender($request);

        $position = $validated['sort_order'];
        unset($validated['sort_order']);

        $lender = new Lender($validated);
        $lender->sort_order = 999999; // placed properly just below
        $lender->save();

        $this->placeAt($lender, $position);

        return response()->json(['success' => "Lender \"{$lender->name}\" created successfully."]);
    }

    public function update(Request $request, Lender $lender)
    {
        $validated = $this->validateLender($request, $lender);

        $position = $validated['sort_order'];
        unset($validated['sort_order']);

        $lender->update($validated);

        // Order left blank - it keeps its place.
        if ($position !== null) {
            $this->placeAt($lender, $position);
        }

        return response()->json(['success' => "Lender \"{$lender->name}\" updated successfully."]);
    }

    public function destroy(Lender $lender)
    {
        $count = $lender->usedByLeadsCount();

        if ($count > 0) {
            return response()->json([
                'message' => "\"{$lender->name}\" is used on {$count} " . Str::plural('lead', $count)
                    . ' (submitted to or funded by it), so it can\'t be deleted. Make it Inactive instead - it will no longer show in the calculator.',
            ], 422);
        }

        DB::transaction(function () use ($lender) {
            $lender->delete();
            $this->renumber();
        });

        return response()->json(['success' => "Lender \"{$lender->name}\" deleted successfully."]);
    }

    private function validateLender(Request $request, ?Lender $lender = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            // "12,500" from the formatted input.
            'min_monthly_turnover' => str_replace(',', '', (string) $request->input('min_monthly_turnover')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($lender) {
                    $taken = Lender::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($lender, fn ($q) => $q->whereKeyNot($lender->id))
                        ->exists();

                    if ($taken) {
                        $fail('A lender with this name already exists.');
                    }
                },
            ],
            'homeowner_required' => ['required', 'in:0,1'],
            'limited_company_required' => ['required', 'in:0,1'],
            'min_monthly_turnover' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'min_trading_months' => ['required', 'integer', 'min:0', 'max:1200'],
            'is_active' => ['required', 'in:0,1'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ], [
            'name.required' => 'Lender name is required.',
            'name.max' => 'Lender name may not be longer than 100 characters.',
            'homeowner_required.required' => 'Please choose whether the customer must be a homeowner.',
            'limited_company_required.required' => 'Please choose whether the customer must be a limited company.',
            'min_monthly_turnover.required' => 'Minimum monthly turnover is required.',
            'min_monthly_turnover.numeric' => 'Minimum monthly turnover must be a number.',
            'min_monthly_turnover.min' => 'Minimum monthly turnover can\'t be negative.',
            'min_trading_months.required' => 'Minimum trading months is required.',
            'min_trading_months.integer' => 'Minimum trading months must be a whole number.',
            'min_trading_months.min' => 'Minimum trading months can\'t be negative.',
            'min_trading_months.max' => 'Minimum trading months may not be greater than 1200.',
            'is_active.required' => 'Please choose the status.',
            'sort_order.integer' => 'Order must be a whole number.',
            'sort_order.min' => 'Order must be 1 or more.',
            'sort_order.max' => 'Order may not be greater than 9999.',
        ]);

        return [
            'name' => $validated['name'],
            'homeowner_required' => (bool) $validated['homeowner_required'],
            'limited_company_required' => (bool) $validated['limited_company_required'],
            'min_monthly_turnover' => $validated['min_monthly_turnover'],
            'min_trading_months' => (int) $validated['min_trading_months'],
            'is_active' => (bool) $validated['is_active'],
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
        ];
    }

    /**
     * Puts $lender at Order $position (the end when null or past it) and
     * numbers every lender 1, 2, 3 ... with no gaps.
     */
    private function placeAt(Lender $lender, ?int $position): void
    {
        $others = Lender::whereKeyNot($lender->id)->ordered()->get();
        $index = $position === null ? $others->count() : min(max($position, 1) - 1, $others->count());

        $others->splice($index, 0, [$lender]);

        $this->renumber($others);
    }

    private function renumber($lenders = null): void
    {
        foreach (($lenders ?? Lender::ordered()->get())->values() as $i => $lender) {
            if ($lender->sort_order !== $i + 1) {
                Lender::whereKey($lender->id)->update(['sort_order' => $i + 1]);
            }
        }
    }

    private function rows(): array
    {
        // As Lender::usedByLeadsCount(), for every lender at once.
        $submitted = DB::table('lead_lender')
            ->join('leads', 'leads.id', '=', 'lead_lender.lead_id')
            ->select('lead_lender.lender_id', 'lead_lender.lead_id');
        $funded = Lead::withTrashed()
            ->whereNotNull('funded_lender_id')
            ->select('funded_lender_id as lender_id', 'id as lead_id')
            ->toBase();
        $usedCounts = DB::query()
            ->fromSub($submitted->union($funded), 'used')
            ->selectRaw('lender_id, COUNT(DISTINCT lead_id) as total')
            ->groupBy('lender_id')
            ->pluck('total', 'lender_id');

        return Lender::ordered()->get()->map(fn (Lender $lender) => [
            'id' => $lender->id,
            'name' => $lender->name,
            'homeowner_required' => $lender->homeowner_required,
            'limited_company_required' => $lender->limited_company_required,
            'min_monthly_turnover' => (float) $lender->min_monthly_turnover,
            'min_trading_months' => $lender->min_trading_months,
            'is_active' => $lender->is_active,
            'sort_order' => $lender->sort_order,
            'leads_count' => (int) ($usedCounts[$lender->id] ?? 0),
        ])->values()->all();
    }
}

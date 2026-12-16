<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadApplicant;
use App\Services\LeadLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Applicant & Address Details on Lead Details (NFS). The Funding
 * Manager adds the main applicant's home address history and home
 * owner status, and the same for every other owner / director, with
 * their personal details. Every person's addresses must cover the
 * last 3 years (LeadApplicant::HISTORY_YEARS). The section is saved
 * as a whole - what's sent replaces what was there.
 */
class LeadApplicantController extends Controller
{
    use AuthorizesRequests;

    private const MAX_PEOPLE = 20;

    private const MAX_ADDRESSES = 10;

    public function update(Request $request, Lead $lead)
    {
        $this->authorize('editApplicants', $lead);

        $rules = [
            'applicants' => ['required', 'array', 'min:1', 'max:' . self::MAX_PEOPLE],
            'applicants.*.home_owner_status' => ['required', Rule::in(LeadApplicant::HOME_OWNER_STATUSES)],
            'applicants.*.addresses' => ['required', 'array', 'min:1', 'max:' . self::MAX_ADDRESSES],
            'applicants.*.addresses.*.address' => ['required', 'string', 'max:2000'],
            'applicants.*.addresses.*.living_since' => ['required', 'date', 'before_or_equal:today'],
        ];

        // The first entry is the main applicant (the lead's customer);
        // every other one is an owner / director with their own details.
        foreach (array_keys((array) $request->input('applicants', [])) as $i) {
            if ($i === 0) {
                continue;
            }

            $rules += [
                "applicants.{$i}.name" => ['required', 'string', 'max:255'],
                "applicants.{$i}.date_of_birth" => ['required', 'date', 'before:today'],
                "applicants.{$i}.email" => ['nullable', 'email', 'max:255'],
                "applicants.{$i}.mobile_no" => ['nullable', 'regex:/^[0-9]{10}$/'],
            ];
        }

        $validator = validator($request->all(), $rules, [
            'applicants.*.home_owner_status.required' => 'Please choose the Home Owner Status.',
            'applicants.*.home_owner_status.in' => 'Please choose a valid Home Owner Status.',
            'applicants.*.addresses.required' => 'Please add the current home address.',
            'applicants.*.addresses.max' => 'You can add up to ' . self::MAX_ADDRESSES . ' addresses per person.',
            'applicants.*.addresses.*.address.required' => 'Please enter the home address.',
            'applicants.*.addresses.*.living_since.required' => 'Please enter the Living Since date.',
            'applicants.*.addresses.*.living_since.date' => 'Please enter a valid Living Since date.',
            'applicants.*.addresses.*.living_since.before_or_equal' => 'Living Since cannot be in the future.',
            'applicants.*.name.required' => 'Please enter the name.',
            'applicants.*.date_of_birth.required' => 'Please enter the date of birth.',
            'applicants.*.date_of_birth.date' => 'Please enter a valid date of birth.',
            'applicants.*.date_of_birth.before' => 'The date of birth must be in the past.',
            'applicants.*.email.email' => 'Please enter a valid email address.',
            'applicants.*.mobile_no.regex' => 'The mobile number must be exactly 10 digits.',
        ]);

        $validator->after(fn (Validator $validator) => $this->checkHistories($validator));

        // validate() returns explicitly-ruled entries first - put the
        // people (main applicant first) and their addresses back in order.
        $applicants = $validator->validate()['applicants'];
        ksort($applicants);

        foreach ($applicants as &$applicant) {
            ksort($applicant['addresses']);
        }
        unset($applicant);

        DB::transaction(function () use ($lead, $applicants) {
            $lead->applicants()->delete();

            foreach (array_values($applicants) as $i => $data) {
                $primary = $i === 0;

                $applicant = $lead->applicants()->create([
                    'is_primary' => $primary,
                    'name' => $primary ? null : trim($data['name']),
                    'date_of_birth' => $primary ? null : $data['date_of_birth'],
                    'email' => $primary ? null : ($data['email'] ?? null),
                    'mobile_no' => $primary ? null : ($data['mobile_no'] ?? null),
                    'home_owner_status' => $data['home_owner_status'],
                    'sort_order' => $i,
                ]);

                foreach (array_values($data['addresses']) as $j => $address) {
                    $applicant->addresses()->create([
                        'address' => trim($address['address']),
                        'living_since' => $address['living_since'],
                        'sort_order' => $j,
                    ]);
                }
            }

            LeadLogger::applicantsUpdated($lead, count($applicants) - 1);
        });

        return response()->json([
            'success' => true,
            'message' => "Applicant & address details saved for Lead #{$lead->display_id}.",
        ]);
    }

    /**
     * Each person's addresses run newest first (current address, then
     * each previous one, each starting before the one after it) and
     * together reach back at least 3 years.
     */
    private function checkHistories(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        foreach ($validator->getData()['applicants'] as $i => $applicant) {
            $dates = collect($applicant['addresses'])->pluck('living_since')->values();

            foreach ($dates as $j => $date) {
                if ($j > 0 && Carbon::parse($date)->gte(Carbon::parse($dates[$j - 1]))) {
                    $validator->errors()->add(
                        "applicants.{$i}.addresses.{$j}.living_since",
                        'A previous address must start before the address after it.'
                    );
                }
            }

            if (!LeadApplicant::coversHistory($dates)) {
                $covered = LeadApplicant::periodLabel(LeadApplicant::historyStart($dates));

                $validator->errors()->add(
                    "applicants.{$i}.addresses",
                    "The address history must cover the last " . LeadApplicant::HISTORY_YEARS . " years (it covers {$covered}). Please add the previous address."
                );
            }
        }
    }
}

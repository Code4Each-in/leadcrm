<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * NFS Lead Staging - the Funding Manager's (Account Manager's) stages,
 * in their own group, NFS only. "Submitted" asks for the lenders the
 * application went to, "Funded" for the funding details (see
 * LeadWorkflowService::setStage()).
 *
 * Keys that clash with AU Savers stages (call_back, contracts_signed
 * ...) are prefixed nfs_. A key that already exists is left alone.
 */
return new class extends Migration
{
    private const GROUP = 'Funding Manager';

    private const STAGES = [
        ['nfs_call_back', 'Call Back'],
        ['nfs_wip', 'WIP'],
        ['nfs_not_interested', 'Not Interested'],
        ['pri_issued', 'PRI Issued'],
        ['pri_signed', 'PRI Signed'],
        ['documents_expected', 'Documents Expected'],
        ['documents_received_partial', 'Documents Received - Partial'],
        ['documents_received_full', 'Documents Received - Full'],
        ['submitted_to_lenders', 'Submitted'],
        ['lender_info_requested', 'Information Requested by the Lender'],
        ['lender_info_submitted', 'Information Submitted to the Lender'],
        ['lender_approved', 'Approved by the Lender'],
        ['lender_declined', 'Declined by the Lender'],
        ['offer_sent', 'Offer Sent to the Customer'],
        ['offer_negotiation', 'Offer Negotiation with the Customer'],
        ['offer_declined_by_merchant', 'Offer - Declined by the Merchant'],
        ['offer_accepted_by_merchant', 'Offer - Accepted by the Merchant'],
        ['nfs_contracts_requested', 'Contracts Requested'],
        ['nfs_contracts_signed', 'Contracts Signed'],
        ['funded', 'Funded'],
        ['additional_funding_requested', 'Additional Funding Requested'],
    ];

    public function up(): void
    {
        $manager = (int) config('roles.manager', 6);
        $nfs = 1; // Product::NFS_ID
        $now = now();

        $groupId = DB::table('lead_stage_groups')
            ->where('name', self::GROUP)
            ->whereNull('deleted_at')
            ->value('id');

        if (!$groupId) {
            $groupId = DB::table('lead_stage_groups')->insertGetId([
                'name' => self::GROUP,
                'color' => 'contracts',
                'products' => json_encode([$nfs]),
                'sort_order' => (int) DB::table('lead_stage_groups')->whereNull('deleted_at')->max('sort_order') + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (self::STAGES as $i => [$key, $name]) {
            if (DB::table('lead_stages')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('lead_stages')->insert([
                'key' => $key,
                'name' => $name,
                'group_id' => $groupId,
                'roles' => json_encode([$manager]),
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Stages leads are still at are kept (soft-deleted) so they keep their name.
        foreach (self::STAGES as [$key]) {
            DB::table('leads')->where('status', $key)->exists()
                ? DB::table('lead_stages')->where('key', $key)->update(['deleted_at' => now()])
                : DB::table('lead_stages')->where('key', $key)->delete();
        }

        $groupId = DB::table('lead_stage_groups')->where('name', self::GROUP)->whereNull('deleted_at')->value('id');

        if ($groupId && !DB::table('lead_stages')->where('group_id', $groupId)->whereNull('deleted_at')->exists()) {
            DB::table('lead_stage_groups')->where('id', $groupId)->update(['deleted_at' => now()]);
        }
    }
};

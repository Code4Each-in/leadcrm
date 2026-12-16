<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * NFS Lead Staging - the MIS stages, in their own group (NFS only):
 * - Assigned to MIS - where a published NFS lead starts (LeadObserver);
 *   no role picks it (Admin / Super Admin can, as with every stage).
 * - Lead Assigned to FM - set together with assigning the Funding
 *   Manager (the lead page's Assign modal), like AU Savers' Assign to AM.
 * - Lead Sent back to FS/AE - hands the lead back to its Funding
 *   Specialist to edit (Lead::AE_RETURN_STAGES).
 * - Voice Log Attached / Voice Log Not Found / Lead Rejected.
 *
 * A key that already exists is left alone.
 */
return new class extends Migration
{
    private const GROUP = 'MIS';

    private const KEYS = [
        'assigned_to_mis',
        'assigned_to_fm',
        'sent_back_to_fs',
        'voice_log_attached',
        'voice_log_not_found',
        'lead_rejected',
    ];

    public function up(): void
    {
        $mis = (int) config('roles.mis', 3);
        $nfs = 1; // Product::NFS_ID

        $now = now();

        $groupId = DB::table('lead_stage_groups')
            ->where('name', self::GROUP)
            ->whereJsonContains('products', $nfs)
            ->whereNull('deleted_at')
            ->value('id');

        if (!$groupId) {
            $groupId = DB::table('lead_stage_groups')->insertGetId([
                'name' => self::GROUP,
                'color' => 'loa',
                'products' => json_encode([$nfs]),
                'sort_order' => (int) DB::table('lead_stage_groups')->whereNull('deleted_at')->max('sort_order') + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $stages = [
            ['assigned_to_mis', 'Assigned to MIS', []],
            ['assigned_to_fm', 'Lead Assigned to FM', [$mis]],
            ['sent_back_to_fs', 'Lead Sent back to FS/AE', [$mis]],
            ['voice_log_attached', 'Voice Log Attached', [$mis]],
            ['voice_log_not_found', 'Voice Log Not Found', [$mis]],
            ['lead_rejected', 'Lead Rejected', [$mis]],
        ];

        foreach ($stages as $i => [$key, $name, $roles]) {
            if (DB::table('lead_stages')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('lead_stages')->insert([
                'key' => $key,
                'name' => $name,
                'group_id' => $groupId,
                'roles' => json_encode($roles),
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Stages leads are still at are kept (soft-deleted) so they keep their name.
        foreach (self::KEYS as $key) {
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

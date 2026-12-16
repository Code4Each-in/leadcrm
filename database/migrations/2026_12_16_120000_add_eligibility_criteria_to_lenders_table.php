<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each lender's criteria for the Lenders Qualifying Calculator (see
 * Lender::isEligible()), from the "Lender Criteria" sheet of
 * Calculator-Lender Criteria.xlsx: whether the customer must be a
 * homeowner / a limited company, the minimum monthly turnover (£) and
 * the minimum trading months.
 */
return new class extends Migration
{
    /** [name, homeowner required, limited company required, min monthly turnover, min trading months] */
    private const CRITERIA = [
        ['Got Capital', false, false, 7000, 6],
        ['Swiftfund', false, false, 20000, 6],
        ['Bizcap', false, false, 12000, 4],
        ['Youlend-MCA', false, false, 5000, 4],
        ['365 Business Finance-MCA', false, false, 10000, 6],
        ['Funding Circle', false, true, 3000, 24],
        ['Iwoca', false, true, 3000, 12],
        ['Capify', false, true, 10000, 6],
        ['Maxcap', false, true, 15000, 12],
        ['MyCashLine', false, true, 15000, 12],
        ['Elect Capital', false, true, 35000, 12],
        ['Funding Alternative', false, true, 10000, 6],
        ['Cube Funder', false, true, 4000, 3],
        ['Juice', false, true, 20000, 12],
        ['Sigma', false, true, 12500, 18],
        ['Cashera', false, true, 15000, 6],
        ['Wayflyer', false, true, 25000, 24],
        ['Simply Funded', false, true, 5000, 6],
        ['SAPI-MCA', false, true, 3500, 12],
        ['Kingsway', true, false, 10000, 24],
        ['Nationwide-Secured', true, false, 5000, 6],
        ['Inter-Bay-Secured', true, false, 10000, 24],
        ['Selina-Secured', true, false, 10000, 6],
        ['Merchant Money', true, true, 30000, 24],
        ['Fleximize', true, true, 5000, 6],
        ['Lending Crowd', true, true, 9000, 24],
        ['Nucleus', true, true, 10000, 12],
        ['Rebuilding', true, true, 10000, 24],
        ['Credit-4', true, true, 10000, 6],
        ['Accerdo-Secured', true, true, 10000, 12],
        ['Adelpha Capital', true, true, 3000, 6],
        ['Multifi', true, true, 5000, 12],
        ['Sedna', true, true, 8000, 6],
    ];

    public function up(): void
    {
        Schema::table('lenders', function (Blueprint $table) {
            $table->boolean('homeowner_required')->default(false)->after('name');
            $table->boolean('limited_company_required')->default(false)->after('homeowner_required');
            $table->decimal('min_monthly_turnover', 12, 2)->default(0)->after('limited_company_required');
            $table->unsignedSmallInteger('min_trading_months')->default(0)->after('min_monthly_turnover');
        });

        $now = now();

        foreach (self::CRITERIA as [$name, $homeowner, $limited, $turnover, $months]) {
            DB::table('lenders')->updateOrInsert(['name' => $name], [
                'homeowner_required' => $homeowner,
                'limited_company_required' => $limited,
                'min_monthly_turnover' => $turnover,
                'min_trading_months' => $months,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('lenders', function (Blueprint $table) {
            $table->dropColumn(['homeowner_required', 'limited_company_required', 'min_monthly_turnover', 'min_trading_months']);
        });
    }
};

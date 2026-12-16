<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lenders Qualifying Calculator (NFS): the details the Funding Manager
 * last checked the lenders with - the lead's eligible lenders follow
 * from them (Lead::eligibleLenderIds()), and only those can be picked
 * at the Submitted stage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->boolean('calc_limited_company')->nullable()->after('expected_renewal_date');
            $table->decimal('calc_monthly_turnover', 12, 2)->nullable()->after('calc_limited_company');
            $table->boolean('calc_homeowner')->nullable()->after('calc_monthly_turnover');
            $table->unsignedSmallInteger('calc_trading_months')->nullable()->after('calc_homeowner');
            $table->timestamp('calc_checked_at')->nullable()->after('calc_trading_months');
            $table->foreignId('calc_checked_by')->nullable()->after('calc_checked_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('calc_checked_by');
            $table->dropColumn(['calc_limited_company', 'calc_monthly_turnover', 'calc_homeowner', 'calc_trading_months', 'calc_checked_at']);
        });
    }
};

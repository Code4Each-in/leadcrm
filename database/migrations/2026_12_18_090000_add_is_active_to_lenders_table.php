<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lender Management: a lender that is no longer used is made inactive
 * instead of deleted - it drops out of the Lenders Qualifying Calculator
 * and the Submitted / Funded lists, while the leads it was already
 * submitted to or funded by keep its name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lenders', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('min_trading_months');
        });
    }

    public function down(): void
    {
        Schema::table('lenders', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};

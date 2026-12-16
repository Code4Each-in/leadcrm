<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSD (Contract Start Date) and CED (Contract End Date), entered when
 * a lead is moved to Contract Live. Nullable: only Contract Live
 * leads have them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->date('contract_start_date')->nullable()->after('status');
            $table->date('contract_end_date')->nullable()->after('contract_start_date');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['contract_start_date', 'contract_end_date']);
        });
    }
};

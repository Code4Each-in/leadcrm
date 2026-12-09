<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional Weekend band for multi-rate pricing, alongside Day,
 * Evening and Night. Nullable: existing records (and multi-rate
 * contracts without a weekend band) leave it empty, which counts
 * as 0 kWh in the Total EAC and Annual Spend.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_pricings', function (Blueprint $table) {
            $table->decimal('weekend_consumption_kwh', 12, 2)->nullable()->after('night_consumption_kwh');
            $table->decimal('weekend_unit_rate_pence', 10, 4)->nullable()->after('evening_unit_rate_pence');
        });
    }

    public function down(): void
    {
        Schema::table('lead_pricings', function (Blueprint $table) {
            $table->dropColumn(['weekend_consumption_kwh', 'weekend_unit_rate_pence']);
        });
    }
};

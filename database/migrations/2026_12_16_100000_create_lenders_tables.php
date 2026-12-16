<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * NFS lenders:
 * - lenders - the lenders an application can be submitted to (seeded
 *   with the list below).
 * - lead_lender - the lenders a lead was submitted to (the Funding
 *   Manager's "Submitted" stage), who recorded it and when.
 * - leads: the "Funded" stage's details.
 */
return new class extends Migration
{
    private const LENDERS = [
        '365 Business Finance-MCA',
        'Accerdo-Secured',
        'Adelpha Capital',
        'Bizcap',
        'Capify',
        'Cashera',
        'Credit-4',
        'Cube Funder',
        'Elect Capital',
        'Fleximize',
        'Funding Alternative',
        'Funding Circle',
        'Got Capital',
        'Inter-Bay-Secured',
        'Iwoca',
        'Juice',
        'Kingsway',
        'Lending Crowd',
        'Maxcap',
        'Merchant Money',
        'Multifi',
        'MyCashLine',
        'Nationwide-Secured',
        'Nucleus',
        'Rebuilding',
        'SAPI-MCA',
        'Sedna',
        'Selina-Secured',
        'Sigma',
        'Simply Funded',
        'Swiftfund',
        'Wayflyer',
        'Youlend-MCA',
    ];

    public function up(): void
    {
        Schema::create('lenders', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lead_lender', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['lead_id', 'lender_id']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->date('funded_date')->nullable()->after('contract_end_date');
            $table->decimal('funded_amount', 12, 2)->nullable()->after('funded_date');
            $table->decimal('payback_amount', 12, 2)->nullable()->after('funded_amount');
            $table->unsignedSmallInteger('loan_term_months')->nullable()->after('payback_amount');
            $table->decimal('split_percent', 5, 2)->nullable()->after('loan_term_months');
            $table->foreignId('funded_lender_id')->nullable()->after('split_percent')->constrained('lenders')->nullOnDelete();
            $table->date('expected_renewal_date')->nullable()->after('funded_lender_id');
        });

        $now = now();

        DB::table('lenders')->insert(array_map(fn ($name, $i) => [
            'name' => $name,
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::LENDERS, array_keys(self::LENDERS)));
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('funded_lender_id');
            $table->dropColumn(['funded_date', 'funded_amount', 'payback_amount', 'loan_term_months', 'split_percent', 'expected_renewal_date']);
        });

        Schema::dropIfExists('lead_lender');
        Schema::dropIfExists('lenders');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Applicant & Address Details (NFS): the main applicant and any other
 * owners / directors, each with their home owner status and a home
 * address history covering at least the last 3 years.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            // The main applicant's name / DOB / email / mobile are the
            // lead's own customer details - only stored for the others.
            $table->boolean('is_primary')->default(false);
            $table->string('name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile_no', 20)->nullable();
            $table->string('home_owner_status', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lead_applicant_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_applicant_id')->constrained()->cascadeOnDelete();
            $table->text('address');
            $table->date('living_since');
            // 0 = current address, then each previous one.
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_applicant_addresses');
        Schema::dropIfExists('lead_applicants');
    }
};

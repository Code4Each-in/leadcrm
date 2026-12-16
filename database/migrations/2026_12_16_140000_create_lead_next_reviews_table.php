<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Next Review Period (NFS): when a business doesn't qualify or the
 * funding doesn't go through, the user records when to look at the
 * lead again. On that date they are reminded in the portal and by
 * email (NextReviewReminderService). Every entry is kept as history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_next_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->date('review_date');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->index(['review_date', 'reminded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_next_reviews');
    }
};

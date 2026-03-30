<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eligible_candidate_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('destination_type');
            $table->string('destination_label');
            $table->date('proposed_date');
            $table->unsignedInteger('duration_days');
            $table->boolean('is_first_training');
            $table->string('status')->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique('eligible_candidate_id');
            $table->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

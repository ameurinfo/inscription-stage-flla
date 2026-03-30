<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('score_rule_id')->constrained()->cascadeOnDelete();
            $table->string('input_value')->nullable();
            $table->decimal('computed_score', 8, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['application_id', 'score_rule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_scores');
    }
};

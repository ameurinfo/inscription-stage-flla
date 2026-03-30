<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_score_totals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_total', 8, 2)->default(0);
            $table->decimal('admin_extra_points', 8, 2)->default(0);
            $table->decimal('final_total', 8, 2)->default(0);
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique('application_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_score_totals');
    }
};

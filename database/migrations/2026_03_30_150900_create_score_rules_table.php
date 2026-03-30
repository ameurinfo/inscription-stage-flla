<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('score_rules', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('code')->unique();
            $table->string('label');
            $table->string('input_type');
            $table->decimal('points', 8, 2)->default(0);
            $table->unsignedInteger('max_count')->default(1);
            $table->boolean('requires_file')->default(false);
            $table->json('metadata_json')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_rules');
    }
};

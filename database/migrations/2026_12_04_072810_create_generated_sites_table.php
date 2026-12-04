<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            // gemini | template (template = deterministic fallback, no AI key)
            $table->string('generator')->default('template');
            // draft | published
            $table->string('status')->default('draft');
            $table->string('title');
            $table->string('tagline')->nullable();
            $table->text('generation_note')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_sites');
    }
};

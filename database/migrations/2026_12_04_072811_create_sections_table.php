<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_site_id')->constrained()->cascadeOnDelete();
            // hero | about | services | pricing | gallery | contact | hours
            $table->string('key');
            $table->string('title');
            $table->longText('body'); // HTML fragment rendered on the public page
            $table->json('source_refs')->nullable(); // [{label, url}] — where each fact came from
            $table->boolean('verified')->default(true); // false => renders "To be confirmed with the owner"
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};

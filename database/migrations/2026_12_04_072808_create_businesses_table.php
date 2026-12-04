<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->string('category')->nullable(); // e.g. Cafe, Salon
            // Structured facts, each nullable. Anything left null is UNVERIFIED
            // and the generated site must render it as "To be confirmed with the owner".
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('hours')->nullable();
            $table->string('website')->nullable();
            $table->string('email')->nullable();
            $table->text('description')->nullable();
            $table->json('services')->nullable(); // [{name, price, duration, note}]
            $table->text('google_business_text')->nullable();
            $table->string('google_business_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};

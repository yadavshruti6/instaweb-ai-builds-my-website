<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            // social_link | google_business | website | pdf | price_list | photo | web_search
            $table->string('kind');
            $table->string('label')->nullable();
            $table->string('url')->nullable();
            $table->string('file_path')->nullable();
            $table->longText('raw_text')->nullable();
            // ok | blocked | unreachable | pending
            $table->string('fetch_status')->default('pending');
            $table->string('fetch_note')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_materials');
    }
};

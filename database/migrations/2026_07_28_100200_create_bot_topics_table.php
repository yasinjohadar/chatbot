<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_domain_id')->constrained('bot_domains')->cascadeOnDelete();
            $table->string('name');
            $table->json('keywords')->nullable();
            $table->text('reply_guidelines')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_topics');
    }
};

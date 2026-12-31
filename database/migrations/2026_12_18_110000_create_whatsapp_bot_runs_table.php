<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One row per reply the bot generated with the AI model (feeds the bot stats page). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_bot_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->nullable()->constrained('whatsapp_chats')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('whatsapp_messages')->nullOnDelete();
            $table->string('mode', 16);                 // customer | technical
            $table->boolean('is_group')->default(false);
            $table->text('question')->nullable();
            $table->string('provider', 64)->nullable();
            $table->string('model', 191)->nullable();
            $table->string('outcome', 16);              // answered | failed | handoff
            $table->unsignedInteger('knowledge_hits')->default(0);
            $table->boolean('web_used')->default(false);
            $table->json('tools')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->unsignedInteger('cache_write_tokens')->default(0);
            $table->unsignedInteger('reasoning_tokens')->default(0);
            $table->decimal('cost_usd', 12, 6)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['outcome', 'created_at']);
            $table->index(['model', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_bot_runs');
    }
};

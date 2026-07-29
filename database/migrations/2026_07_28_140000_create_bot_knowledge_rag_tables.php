<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_knowledge_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['upload', 'url', 'site']);
            $table->string('source_uri', 2048)->nullable();
            $table->foreignId('bot_domain_id')->nullable()->constrained('bot_domains')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('max_pages')->default(50);
            $table->unsignedInteger('refresh_hours')->default(168);
            $table->enum('sync_status', ['idle', 'pending', 'syncing', 'ready', 'failed'])->default('idle');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('next_sync_at')->nullable();
            $table->unsignedInteger('pages_count')->default(0);
            $table->unsignedInteger('chunks_count')->default(0);
            $table->text('last_error')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'next_sync_at']);
            $table->index('type');
            $table->index('sync_status');
        });

        Schema::create('bot_knowledge_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_knowledge_source_id')->constrained('bot_knowledge_sources')->cascadeOnDelete();
            $table->string('url', 2048)->nullable();
            $table->string('title')->nullable();
            $table->longText('content');
            $table->string('content_hash', 64)->nullable();
            $table->enum('status', ['pending', 'ready', 'failed'])->default('pending');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['bot_knowledge_source_id', 'status']);
        });

        Schema::create('bot_knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_knowledge_source_id')->constrained('bot_knowledge_sources')->cascadeOnDelete();
            $table->foreignId('bot_knowledge_page_id')->constrained('bot_knowledge_pages')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index')->default(0);
            $table->text('content');
            $table->json('embedding')->nullable();
            $table->unsignedSmallInteger('token_estimate')->nullable();
            $table->timestamps();

            $table->index(['bot_knowledge_source_id', 'bot_knowledge_page_id'], 'bk_chunks_source_page_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_knowledge_chunks');
        Schema::dropIfExists('bot_knowledge_pages');
        Schema::dropIfExists('bot_knowledge_sources');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-conversation state (private chat or group) on the support instance.
        Schema::create('whatsapp_chats', function (Blueprint $table) {
            $table->id();
            $table->string('instance_name', 191)->default('');
            $table->string('chat_jid', 191);
            $table->boolean('is_group')->default(false);
            $table->string('title')->nullable();
            $table->timestamp('bot_paused_until')->nullable();
            $table->string('paused_reason', 32)->nullable(); // staff | handoff | manual
            $table->timestamp('handoff_requested_at')->nullable();
            $table->text('handoff_reason')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['instance_name', 'chat_jid']);
            $table->index('handoff_requested_at');
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreignId('chat_id')->nullable()->after('contact_id')->constrained('whatsapp_chats')->nullOnDelete();
            $table->boolean('is_group')->default(false)->after('chat_id');
            $table->string('sender_jid', 191)->nullable()->after('is_group');
            $table->string('sender_name')->nullable()->after('sender_jid');
            $table->string('quoted_message_id', 191)->nullable()->after('sender_name');
            $table->string('source', 16)->nullable()->after('quoted_message_id'); // contact | bot | api | phone
        });

        Schema::table('bot_knowledge_sources', function (Blueprint $table) {
            $table->string('audience', 16)->default('both')->after('bot_domain_id'); // customer | technical | both
        });

        Schema::table('bot_knowledge_chunks', function (Blueprint $table) {
            $table->string('embedding_model', 191)->nullable()->after('embedding');
        });
    }

    public function down(): void
    {
        Schema::table('bot_knowledge_chunks', fn (Blueprint $table) => $table->dropColumn('embedding_model'));
        Schema::table('bot_knowledge_sources', fn (Blueprint $table) => $table->dropColumn('audience'));
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chat_id');
            $table->dropColumn(['is_group', 'sender_jid', 'sender_name', 'quoted_message_id', 'source']);
        });
        Schema::dropIfExists('whatsapp_chats');
    }
};

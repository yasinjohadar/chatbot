<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** People who showed real interest in a private chat (one per chat), for the team to follow up. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->unique()->constrained('whatsapp_chats')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('whatsapp_contacts')->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('interest')->nullable();
            $table->text('summary')->nullable();
            $table->string('status', 16)->default('new'); // new | contacted | enrolled | not_interested
            $table->text('notes')->nullable();
            $table->timestamp('follow_up_sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_leads');
    }
};

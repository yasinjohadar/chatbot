<?php

use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoResponder\ContactIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which phone a hidden WhatsApp id (LID) belongs to; see ContactIdentity. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_lids', function (Blueprint $table) {
            $table->id();
            $table->string('lid')->unique();
            $table->string('phone_jid')->index();
            $table->timestamps();
        });

        // Link the customers whose webhooks are already stored.
        $identity = app(ContactIdentity::class);
        foreach (WhatsAppWebhookEvent::query()->lazyById(200) as $event) {
            try {
                $identity->learnFromPayload((array) $event->payload);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_lids');
    }
};

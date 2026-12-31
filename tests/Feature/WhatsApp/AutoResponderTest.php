<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Jobs\DetectStaffInterventionJob;
use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Jobs\ProcessWhatsAppWebhookEventJob;
use App\Models\EvolutionInstance;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\SentMessageRegistry;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const BOT = '963900000000@s.whatsapp.net';
const CUSTOMER = '963911111111@s.whatsapp.net';
const MEMBER = '963922222222@s.whatsapp.net';
const GROUP = '120363000000000001@g.us';

beforeEach(function () {
    Queue::fake();
    Http::preventStrayRequests();
    Http::fake(['evo.test/*' => fn (Request $r) => str_contains($r->url(), 'getBase64FromMediaMessage')
        ? Http::response(['base64' => base64_encode('ogg-bytes'), 'mimetype' => 'audio/ogg; codecs=opus'])
        : Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]);

    app(WhatsAppSettingsService::class)->updateSettings([
        'whatsapp_enabled' => 'true',
        'auto_reply' => 'true',
        'auto_reply_use_ai' => 'true',
        'auto_reply_groups_enabled' => 'true',
        'auto_reply_web_search_enabled' => 'false',
        'auto_reply_initial_delay_min' => '0',
        'auto_reply_initial_delay_max' => '0',
        'auto_reply_contact_cooldown' => '1',
        'auto_reply_history_messages' => '12',
        'delay_between_messages' => '0',
        'random_delay_enabled' => 'false',
        'evolution_base_url' => 'https://evo.test',
        'evolution_api_key' => 'key',
        'evolution_instance_name' => 'support',
        'evolution_rotation_enabled' => 'false',
    ]);

    EvolutionInstance::create(['instance_name' => 'support', 'owner_jid' => BOT, 'connection_status' => 'open']);
});

/** Run the webhook job for a messages.upsert record. */
function receive(array $data): void
{
    $event = WhatsAppWebhookEvent::create([
        'event_id' => uniqid('evt', true),
        'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => $data],
    ]);

    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(App\Services\WhatsApp\WebhookParser::class), app(WhatsAppAutoReplyService::class));
}

function textRecord(string $id, string $remoteJid, string $text, array $extra = []): array
{
    return array_replace_recursive([
        'key' => ['remoteJid' => $remoteJid, 'fromMe' => false, 'id' => $id],
        'pushName' => 'Sara',
        'message' => ['conversation' => $text],
        'messageTimestamp' => time(),
    ], $extra);
}

function groupRecord(string $id, string $text, array $context = [], string $participant = MEMBER): array
{
    return [
        'key' => ['remoteJid' => GROUP, 'fromMe' => false, 'id' => $id, 'participant' => $participant],
        'pushName' => 'Sara',
        'message' => ['extendedTextMessage' => array_filter(['text' => $text, 'contextInfo' => $context ?: null])],
        'messageTimestamp' => time(),
    ];
}

function scheduledKeys(): array
{
    $keys = [];
    Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, function ($job) use (&$keys) {
        $keys[] = $job->conversationKey;

        return true;
    });

    return $keys;
}

it('stores a private message with its chat and schedules a reply', function () {
    receive(textRecord('P1', CUSTOMER, 'ما هي رسوم التسجيل؟'));

    $message = WhatsAppMessage::firstWhere('meta_message_id', 'P1');
    expect($message->is_group)->toBeFalse()
        ->and($message->sender_jid)->toBe(CUSTOMER)
        ->and($message->chat->chat_jid)->toBe(CUSTOMER)
        ->and($message->sender_name)->toBe('Sara');

    expect(scheduledKeys())->toBe([(string) $message->chat_id]);
});

it('stores group messages under the group, never as a private chat from the member', function () {
    receive(groupRecord('G0', 'صباح الخير يا شباب'));

    $message = WhatsAppMessage::firstWhere('meta_message_id', 'G0');
    expect($message->is_group)->toBeTrue()
        ->and($message->chat->chat_jid)->toBe(GROUP)
        ->and($message->sender_jid)->toBe(MEMBER);

    // Not addressed to the bot: stored only.
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);
    expect(WhatsAppChat::where('chat_jid', MEMBER)->exists())->toBeFalse();
});

it('answers in a group when the bot is mentioned by number', function () {
    receive(groupRecord('G1', '@963900000000 كيف أنفذ migrate؟', ['mentionedJid' => [BOT]]));

    expect(scheduledKeys())->toHaveCount(1);
});

it('answers in a group when the bot is mentioned by its learned LID', function () {
    EvolutionInstance::where('instance_name', 'support')->first()->update(['metadata' => ['lid' => '55555@lid']]);
    Cache::flush();

    receive(groupRecord('G2', '@55555 سؤال', ['mentionedJid' => ['55555@lid']]));

    expect(scheduledKeys())->toHaveCount(1);
});

it('answers in a group when someone replies to a bot message', function () {
    $chat = WhatsAppChat::forJid('support', GROUP, true);
    WhatsAppMessage::create([
        'direction' => 'outbound', 'contact_id' => App\Models\WhatsAppContact::findOrCreateByWaId(GROUP)->id, 'chat_id' => $chat->id,
        'is_group' => true, 'source' => 'bot', 'meta_message_id' => 'BOTMSG', 'type' => 'text', 'body' => 'جواب', 'status' => 'sent',
    ]);

    receive(groupRecord('G3', 'وماذا عن الإصدار الأحدث؟', ['stanzaId' => 'BOTMSG', 'participant' => '1234@lid']));

    expect(scheduledKeys())->toHaveCount(1);
});

it('ignores groups outside the allow-list', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_allowed_groups' => ['999@g.us']]);

    receive(groupRecord('G4', '@963900000000 سؤال', ['mentionedJid' => [BOT]]));

    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);
});

it('treats a message typed on the phone as staff stepping in and pauses the bot', function () {
    receive(textRecord('P2', CUSTOMER, 'مرحبا'));
    receive(textRecord('PHONE1', CUSTOMER, 'أهلاً، معك أحمد من الفريق', ['key' => ['fromMe' => true]]));

    $row = WhatsAppMessage::firstWhere('meta_message_id', 'PHONE1');
    expect($row->source)->toBe('phone');
    Queue::assertPushed(DetectStaffInterventionJob::class);

    (new DetectStaffInterventionJob($row->id))->handle(app(SentMessageRegistry::class), app(WhatsAppSettingsService::class));

    $chat = WhatsAppChat::firstWhere('chat_jid', CUSTOMER);
    expect($chat->isBotPaused())->toBeTrue()->and($chat->paused_reason)->toBe('staff');

    // While paused, new customer messages are not answered.
    Queue::fake();
    receive(textRecord('P3', CUSTOMER, 'هل أنتم موجودون؟'));
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);
});

it('does not pause the bot for echoes of messages we sent through the API', function () {
    app(SentMessageRegistry::class)->remember('API1');

    receive(textRecord('API1', CUSTOMER, 'رسالة من اللوحة', ['key' => ['fromMe' => true]]));

    expect(WhatsAppMessage::where('meta_message_id', 'API1')->exists())->toBeFalse();
    Queue::assertNotPushed(DetectStaffInterventionJob::class);
});

it('deletes the tentative phone row when the id turns out to be ours (webhook raced the send)', function () {
    receive(textRecord('RACE1', CUSTOMER, 'رد البوت', ['key' => ['fromMe' => true]]));
    $row = WhatsAppMessage::firstWhere('meta_message_id', 'RACE1');

    app(SentMessageRegistry::class)->remember('RACE1');
    (new DetectStaffInterventionJob($row->id))->handle(app(SentMessageRegistry::class), app(WhatsAppSettingsService::class));

    expect(WhatsAppMessage::find($row->id))->toBeNull()
        ->and(WhatsAppChat::firstWhere('chat_jid', CUSTOMER)->isBotPaused())->toBeFalse();
});

it('replies to a private chat with the customer assistant, marking the message read', function () {
    WhatsAppAssistant::fake(['رسوم التسجيل 100 دولار.']);
    receive(textRecord('P4', CUSTOMER, 'ما هي رسوم التسجيل؟'));
    $key = scheduledKeys()[0];

    app(WhatsAppAutoReplyService::class)->processConversation($key);

    $reply = WhatsAppMessage::where('direction', 'outbound')->where('source', 'bot')->first();
    expect($reply->body)->toBe('رسوم التسجيل 100 دولار.')->and($reply->meta_message_id)->toStartWith('SENT-');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/chat/markMessageAsRead/support') && $r['readMessages'][0]['id'] === 'P4');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/support') && $r['number'] === CUSTOMER && ! isset($r['quoted']));
});

it('quotes the question and mentions the asker when replying in a group', function () {
    WhatsAppAssistant::fake(['استخدم php artisan migrate.']);
    receive(groupRecord('G5', '@963900000000 كيف أنفذ migrate؟', ['mentionedJid' => [BOT]]));

    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/support')
        && $r['number'] === GROUP
        && $r['quoted']['key']['id'] === 'G5'
        && $r['mentioned'] === [MEMBER]);
});

it('asks for text when a voice note cannot be understood (voice disabled)', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_voice_enabled' => 'false']);

    receive([
        'key' => ['remoteJid' => CUSTOMER, 'fromMe' => false, 'id' => 'AUD1'],
        'message' => ['audioMessage' => ['ptt' => true]],
        'messageTimestamp' => time(),
    ]);

    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/') && str_contains($r['text'], 'كتابةً'));
});

it('transcribes a voice note and answers the transcript', function () {
    Laravel\Ai\Transcription::fake(['كم رسوم التسجيل؟']);
    WhatsAppAssistant::fake(['الرسوم 100 دولار.']);

    receive([
        'key' => ['remoteJid' => CUSTOMER, 'fromMe' => false, 'id' => 'VOICE1'],
        'message' => ['audioMessage' => ['ptt' => true, 'mimetype' => 'audio/ogg; codecs=opus']],
        'messageTimestamp' => time(),
    ]);
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    WhatsAppAssistant::assertPrompted(fn ($prompt) => $prompt->prompt === 'كم رسوم التسجيل؟');
    $voice = WhatsAppMessage::firstWhere('meta_message_id', 'VOICE1');
    expect($voice->body)->toBe('كم رسوم التسجيل؟')->and($voice->payload['transcript'])->toBe('كم رسوم التسجيل؟');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/') && $r['text'] === 'الرسوم 100 دولار.');
});

it('attaches an image to the assistant prompt, keeping its caption as the question', function () {
    WhatsAppAssistant::fake(['هذا خطأ في الاتصال بقاعدة البيانات.']);

    receive([
        'key' => ['remoteJid' => CUSTOMER, 'fromMe' => false, 'id' => 'IMG1'],
        'message' => ['imageMessage' => ['caption' => 'ما هذا الخطأ؟', 'mimetype' => 'image/png'], 'base64' => base64_encode('png-bytes')],
        'messageTimestamp' => time(),
    ]);
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    WhatsAppAssistant::assertPrompted(fn ($prompt) => $prompt->prompt === 'ما هذا الخطأ؟'
        && $prompt->attachments->count() === 1
        && $prompt->attachments->first() instanceof Laravel\Ai\Files\Base64Image);
});

it('answers a voice note in a group only when it replies to the bot', function () {
    $chat = WhatsAppChat::forJid('support', GROUP, true);
    WhatsAppMessage::create([
        'direction' => 'outbound', 'contact_id' => App\Models\WhatsAppContact::findOrCreateByWaId(GROUP)->id, 'chat_id' => $chat->id,
        'is_group' => true, 'source' => 'bot', 'meta_message_id' => 'BOTMSG2', 'type' => 'text', 'body' => 'جواب', 'status' => 'sent',
    ]);

    $voice = fn (string $id, array $context) => [
        'key' => ['remoteJid' => GROUP, 'fromMe' => false, 'id' => $id, 'participant' => MEMBER],
        'message' => ['audioMessage' => array_filter(['ptt' => true, 'contextInfo' => $context ?: null])],
        'messageTimestamp' => time(),
    ];

    receive($voice('GV1', []));
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);

    receive($voice('GV2', ['stanzaId' => 'BOTMSG2']));
    expect(scheduledKeys())->toHaveCount(1);
});

it('passes the previous turns of the chat to the assistant as memory', function () {
    WhatsAppAssistant::fake(['أهلاً مجدداً']);
    receive(textRecord('H1', CUSTOMER, 'السلام عليكم'));
    $chat = WhatsAppChat::firstWhere('chat_jid', CUSTOMER);
    WhatsAppMessage::create(['direction' => 'outbound', 'contact_id' => $chat->messages()->first()->contact_id, 'chat_id' => $chat->id, 'source' => 'bot', 'type' => 'text', 'body' => 'وعليكم السلام', 'status' => 'sent']);

    // The first message was already answered: its debounce buffer is gone.
    Cache::flush();
    Queue::fake();
    receive(textRecord('H2', CUSTOMER, 'كم الرسوم؟'));
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    WhatsAppAssistant::assertPrompted(fn ($prompt) => $prompt->prompt === 'كم الرسوم؟'
        && collect($prompt->agent->messages())->pluck('content')->all() === ['السلام عليكم', 'وعليكم السلام']);
});

it('sends a long code answer in a group as an explanation plus a file, registering both ids', function () {
    $code = implode("\n", array_map(fn ($i) => "echo {$i};", range(1, 40)));
    WhatsAppAssistant::fake(["السبب: متغير غير معرّف.\n\n```php\n{$code}\n```\n\nشغّل الملف."]);

    receive(groupRecord('GC1', '@963900000000 عندي خطأ', ['mentionedJid' => [BOT]]));
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/support')
        && str_contains($r['text'], 'solution.php') && str_contains($r['text'], 'شغّل الملف') && ! str_contains($r['text'], 'echo 1;')
        && isset($r['quoted']));
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendMedia/support')
        && $r['mediatype'] === 'document' && $r['fileName'] === 'solution.php' && base64_decode($r['media']) === $code."\n"
        && $r['number'] === GROUP);

    $file = WhatsAppMessage::where('type', WhatsAppMessage::TYPE_DOCUMENT)->sole();
    expect($file->body)->toBe('solution.php')
        ->and($file->status)->toBe(WhatsAppMessage::STATUS_SENT)
        ->and(app(SentMessageRegistry::class)->wasSentByApi($file->meta_message_id))->toBeTrue();
});

it('searches knowledge with the member\'s previous question for follow-ups', function () {
    WhatsAppAssistant::fake(['جواب', 'جواب 2']);
    $searched = [];
    $this->mock(App\Services\BotKnowledge\KnowledgeRetriever::class, function ($mock) use (&$searched) {
        $mock->shouldReceive('retrieve')->andReturnUsing(function ($q) use (&$searched) {
            $searched[] = $q;

            return collect();
        });
        $mock->shouldReceive('formatForPrompt')->andReturn('');
    });

    receive(groupRecord('GF1', '@963900000000 كيف أعمل migration في Laravel؟', ['mentionedJid' => [BOT]]));
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);
    Illuminate\Support\Facades\Cache::flush();
    receive(groupRecord('GF2', '@963900000000 وفي الإصدار 11؟', ['mentionedJid' => [BOT]]));
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    expect(end($searched))->toContain('migration في Laravel')->toContain('وفي الإصدار 11؟');
});

it('logs each real AI reply for the stats page', function () {
    WhatsAppAssistant::fake(['جواب']);

    receive(textRecord('ST1', CUSTOMER, 'كم الرسوم؟'));
    app(WhatsAppAutoReplyService::class)->processConversation(scheduledKeys()[0]);

    $run = App\Models\WhatsAppBotRun::sole();
    expect($run->outcome)->toBe('answered')
        ->and($run->mode)->toBe('customer')
        ->and($run->question)->toBe('كم الرسوم؟')
        ->and($run->message_id)->toBe(WhatsAppMessage::firstWhere('meta_message_id', 'ST1')->id);
});

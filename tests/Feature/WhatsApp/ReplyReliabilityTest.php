<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Jobs\DetectStaffInterventionJob;
use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Jobs\ProcessWhatsAppWebhookEventJob;
use App\Models\EvolutionInstance;
use App\Models\SystemSetting;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLead;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\Evolution\EvolutionApiClient;
use App\Services\WhatsApp\Evolution\EvolutionApiException;
use App\Services\WhatsApp\Evolution\EvolutionRotatingSendService;
use App\Services\WhatsApp\WebhookParser;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

const R_CUSTOMER = '963933333333@s.whatsapp.net';

beforeEach(function () {
    Carbon::setTestNow(now()); // time only moves when a test travels
    Queue::fake();
    Http::preventStrayRequests();
    $this->failFromSend = null; // fail every sendText from the n-th on
    $this->sends = 0;
    Http::fake(['evo.test/*' => function ($request) {
        if (str_contains($request->url(), '/message/sendText/')) {
            $this->sends++;
            if ($this->failFromSend !== null && $this->sends >= $this->failFromSend) {
                return Http::response(['message' => 'temporary'], 500);
            }
        }

        return Http::response(['key' => ['id' => 'SENT-'.uniqid('', true)]], 201);
    }]);
    app(WhatsAppSettingsService::class)->updateSettings([
        'whatsapp_enabled' => 'true', 'auto_reply' => 'true', 'auto_reply_use_ai' => 'true', 'auto_reply_web_search_enabled' => 'false',
        'auto_reply_initial_delay_min' => '0', 'auto_reply_initial_delay_max' => '0', 'auto_reply_typing_duration' => '0',
        'delay_between_messages' => '0', 'random_delay_enabled' => 'false',
        'evolution_base_url' => 'https://evo.test', 'evolution_api_key' => 'key', 'evolution_instance_name' => 'support', 'evolution_rotation_enabled' => 'false',
    ]);
    EvolutionInstance::create(['instance_name' => 'support', 'owner_jid' => '963900000000@s.whatsapp.net', 'connection_status' => 'open']);
});

afterEach(fn () => Carbon::setTestNow());

/** The customer writes; returns the conversation key. */
function customerWrites(string $id, string $text, ?int $timestamp = null, string $from = R_CUSTOMER): string
{
    $event = WhatsAppWebhookEvent::create(['event_id' => uniqid('e', true), 'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => [
        'key' => ['remoteJid' => $from, 'fromMe' => false, 'id' => $id], 'pushName' => 'Omar',
        'message' => ['conversation' => $text], 'messageTimestamp' => $timestamp ?? now()->getTimestamp(),
    ]]]);
    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(WebhookParser::class), app(WhatsAppAutoReplyService::class));

    return (string) WhatsAppMessage::firstWhere('meta_message_id', $id)->chat_id;
}

function answerNow(string $key): bool
{
    return app(WhatsAppAutoReplyService::class)->processConversation($key);
}

function deliveredReplies(): array
{
    return WhatsAppMessage::where('direction', 'outbound')->where('status', 'sent')->orderBy('id')->pluck('body')->all();
}

describe('no question is lost', function () {
    it('answers a follow-up sent during the cooldown once it is over', function () {
        WhatsAppAssistant::fake(['جواب 1', 'جواب 2']);
        answerNow(customerWrites('A1', 'سؤال أول؟'));
        $key = customerWrites('A2', 'سؤال ثان؟');

        expect(answerNow($key))->toBeFalse()
            ->and(app(WhatsAppAutoReplyService::class)->secondsUntilAutoReplyReady($key))->toBeGreaterThan(0)
            ->and(deliveredReplies())->toBe(['جواب 1']);

        $this->travel(1)->minutes();

        expect(answerNow($key))->toBeTrue()
            ->and(deliveredReplies())->toBe(['جواب 1', 'جواب 2']);
    });

    it('answers a question asked right after the welcome', function () {
        app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_welcome_enabled' => 'true', 'auto_reply_welcome_message' => 'أهلاً']);
        WhatsAppAssistant::fake(['الرسوم 100']);
        answerNow(customerWrites('W1', 'مرحبا'));
        $key = customerWrites('W2', 'كم الرسوم؟');
        $this->travel(1)->minutes();
        answerNow($key);

        expect(deliveredReplies())->toBe(['أهلاً', 'الرسوم 100']);
    });

    it('continues an interrupted reply where it stopped, without asking the AI again', function () {
        app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_chunk_max_chars' => '100']);
        $asked = 0;
        WhatsAppAssistant::fake(function () use (&$asked) {
            $asked++;

            return str_repeat('أ', 90)."\n\n".str_repeat('ب', 90)."\n\n".str_repeat('ج', 90);
        });
        $key = customerWrites('B1', 'سؤال؟');

        $this->failFromSend = 2;
        expect(fn () => answerNow($key))->toThrow(EvolutionApiException::class);
        expect(deliveredReplies())->toHaveCount(1);

        $this->failFromSend = null;
        answerNow($key);

        expect(deliveredReplies())->toBe([str_repeat('أ', 90), str_repeat('ب', 90), str_repeat('ج', 90)])
            ->and($asked)->toBe(1);
    });

    it('answers a newer question after finishing an interrupted reply', function () {
        WhatsAppAssistant::fake(['جواب 1', 'جواب 2']);
        $key = customerWrites('N1', 'سؤال أول؟');
        $this->failFromSend = 1;
        expect(fn () => answerNow($key))->toThrow(EvolutionApiException::class);
        $this->failFromSend = null;

        customerWrites('N2', 'سؤال ثان؟');
        answerNow($key);
        $this->travel(1)->minutes();
        answerNow($key);

        expect(deliveredReplies())->toBe(['جواب 1', 'جواب 2']);
    });

    it('does not finish an interrupted reply after staff took over', function () {
        WhatsAppAssistant::fake(['جواب']);
        $key = customerWrites('S1', 'سؤال؟');
        $this->failFromSend = 1;
        expect(fn () => answerNow($key))->toThrow(EvolutionApiException::class);
        $this->failFromSend = null;

        WhatsAppMessage::firstWhere('meta_message_id', 'S1')->chat->pause('staff', now()->addHour());
        answerNow($key);

        expect(deliveredReplies())->toBe([]);
    });

    it('waits when another worker is answering the same chat', function () {
        WhatsAppAssistant::fake(['جواب']);
        $key = customerWrites('L1', 'سؤال؟');
        $this->travel(1)->minutes();
        $lock = Cache::lock('auto_reply_lock:'.$key, 100);
        $lock->get();

        $job = (new ProcessWhatsAppAutoReplyJob($key))->withFakeQueueInteractions();
        app()->call([$job, 'handle']);
        $job->assertReleased();
        expect(deliveredReplies())->toBe([]);

        $lock->release();
        app()->call([(new ProcessWhatsAppAutoReplyJob($key))->withFakeQueueInteractions(), 'handle']);
        expect(deliveredReplies())->toBe(['جواب']);
    });

    it('leaves the rest of a long reply to a new job before the job times out', function () {
        app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_chunk_max_chars' => '100']);
        WhatsAppAssistant::fake(function () {
            $this->travel(100)->seconds(); // a slow model

            return str_repeat('أ', 90)."\n\n".str_repeat('ب', 90);
        });
        $key = customerWrites('T1', 'سؤال؟');
        answerNow($key);
        expect(deliveredReplies())->toHaveCount(1);
        Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, 2);

        answerNow($key);
        expect(deliveredReplies())->toHaveCount(2);
    });
});

it('keeps answering after a handoff until staff reply', function () {
    WhatsAppAssistant::fake(['جواب 1', 'جواب 2']);
    $key = customerWrites('HO1', 'سؤال؟');
    $chat = WhatsAppChat::sole();
    $chat->requestHandoff('طلب موظفاً', now()->addDay());
    answerNow($key);

    // Still waiting for staff: answered, told not to hand over again, and still on the list.
    expect(deliveredReplies())->toBe(['جواب 1'])
        ->and($chat->fresh()->isAwaitingHuman())->toBeTrue();
    WhatsAppAssistant::assertPrompted(fn ($prompt) => str_contains((string) $prompt->agent->instructions(), 'محوّلة بالفعل إلى الفريق')
        && ! collect($prompt->agent->tools())->contains(fn ($tool) => $tool instanceof App\Ai\Tools\RequestHumanHandoff));

    // Staff answer: now the bot is quiet.
    $chat->fresh()->update(['paused_reason' => 'staff', 'bot_paused_until' => now()->addHour(), 'handoff_requested_at' => null]);
    $this->travel(1)->minutes();
    answerNow(customerWrites('HO2', 'سؤال آخر؟'));
    expect(deliveredReplies())->toBe(['جواب 1']);
});

it('stores but does not answer a message delivered hours late', function () {
    customerWrites('O1', 'قديمة', now()->subHours(5)->getTimestamp());
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);

    customerWrites('O2', 'حديثة', now()->subMinutes(5)->getTimestamp());
    Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, 1);
});

it('answers only the test number while one is set', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_test_phone' => '+963 944 444 444, 00963955555555']);

    customerWrites('P1', 'سؤال', from: R_CUSTOMER);
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);

    customerWrites('P2', 'سؤال', from: '963944444444@s.whatsapp.net');
    customerWrites('P3', 'سؤال', from: '963955555555@s.whatsapp.net');
    Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, 2);
});

it('recognises a customer by phone wherever WhatsApp puts the hidden id', function (array $key) {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_test_phone' => '+963944444444']);
    WhatsAppAssistant::fake(['جواب']);

    $event = WhatsAppWebhookEvent::create(['event_id' => uniqid('e', true), 'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => [
        'key' => [...$key, 'fromMe' => false, 'id' => 'LID1'], 'pushName' => 'Omar',
        'message' => ['conversation' => 'سؤال؟'], 'messageTimestamp' => now()->getTimestamp(),
    ]]]);
    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(WebhookParser::class), app(WhatsAppAutoReplyService::class));

    $message = WhatsAppMessage::firstWhere('meta_message_id', 'LID1');
    expect($message->chat->chat_jid)->toBe('963944444444@s.whatsapp.net');
    answerNow((string) $message->chat_id);
    expect(deliveredReplies())->toBe(['جواب']);
    Http::assertSent(fn ($r) => str_contains($r->url(), '/message/sendText/') && $r['number'] === '963944444444@s.whatsapp.net');
})->with([
    'hidden id in remoteJidAlt' => [['remoteJid' => '963944444444@s.whatsapp.net', 'remoteJidAlt' => '123456789012345@lid', 'addressingMode' => 'pn']],
    'hidden id in remoteJid' => [['remoteJid' => '123456789012345@lid', 'remoteJidAlt' => '963944444444@s.whatsapp.net', 'addressingMode' => 'lid']],
]);

describe('a customer hidden behind a WhatsApp id (LID)', function () {
    beforeEach(function () {
        $this->lid = '77001122334455@lid';
        $this->phone = '905510000000@s.whatsapp.net';
        $this->webhook = function (string $event, array $data) {
            $record = WhatsAppWebhookEvent::create(['event_id' => uniqid('e', true), 'payload' => ['event' => $event, 'instance' => 'support', 'data' => $data]]);
            (new ProcessWhatsAppWebhookEventJob($record))->handle(app(WebhookParser::class), app(WhatsAppAutoReplyService::class));
        };
        $this->staffWrites = fn (string $id) => ($this->webhook)('messages.upsert', [
            'key' => ['remoteJid' => $this->phone, 'fromMe' => true, 'id' => $id],
            'message' => ['conversation' => 'أهلاً'], 'messageTimestamp' => now()->getTimestamp(),
        ]);
        // The flat shape Evolution 2.3.7 sends.
        $this->receipt = fn (string $id, string $status = 'DELIVERY_ACK') => ($this->webhook)('messages.update', [
            'keyId' => $id, 'remoteJid' => $this->lid, 'fromMe' => true, 'status' => $status, 'messageId' => 'evolution-row-id',
        ]);
    });

    it('joins the two chats and stops the bot when staff answer from the phone', function (bool $receiptFirst) {
        WhatsAppAssistant::fake(['جواب']);
        customerWrites('H1', 'سؤال؟', from: $this->lid);

        if ($receiptFirst) {
            ($this->receipt)('ST1');
            ($this->staffWrites)('ST1');
        } else {
            ($this->staffWrites)('ST1');
            ($this->receipt)('ST1');
        }
        app()->call([new DetectStaffInterventionJob(WhatsAppMessage::firstWhere('meta_message_id', 'ST1')->id), 'handle']);

        $chat = WhatsAppChat::sole();
        expect($chat->chat_jid)->toBe($this->phone)
            ->and($chat->title)->toBe('Omar')
            ->and($chat->isBotPaused())->toBeTrue()
            ->and($chat->messages()->count())->toBe(2);

        // The next hidden message lands in the same, paused chat.
        $key = customerWrites('H2', 'سؤال آخر؟', from: $this->lid);
        $this->travel(1)->minutes();
        answerNow($key);
        expect($key)->toBe((string) $chat->id)
            ->and(deliveredReplies())->not->toContain('جواب');
    })->with(['message first' => false, 'receipt first' => true]);

    it('keeps the lead and the handoff of the hidden chat', function () {
        customerWrites('H3', 'سؤال؟', from: $this->lid);
        $hidden = WhatsAppChat::sole();
        $hidden->requestHandoff('طلب موظفاً', now()->addHours(5));
        WhatsAppLead::create(['chat_id' => $hidden->id, 'interest' => 'دورة']);

        ($this->staffWrites)('ST3');
        ($this->receipt)('ST3');

        $chat = WhatsAppChat::sole();
        expect($chat->handoff_reason)->toBe('طلب موظفاً')
            ->and(WhatsAppLead::sole()->only(['chat_id', 'phone', 'interest']))->toBe(['chat_id' => $chat->id, 'phone' => '905510000000', 'interest' => 'دورة']);
    });

    it('never links a customer to the bot number', function () {
        ($this->webhook)('messages.upsert', [
            'key' => ['remoteJid' => $this->lid, 'remoteJidAlt' => '963900000000@s.whatsapp.net', 'fromMe' => false, 'id' => 'H5'],
            'message' => ['conversation' => 'x'], 'messageTimestamp' => now()->getTimestamp(),
        ]);
        expect(DB::table('whatsapp_lids')->count())->toBe(0);
    });

    it('updates delivery ticks and never goes back from read to delivered', function () {
        ($this->staffWrites)('ST6');
        ($this->receipt)('ST6', 'READ');
        ($this->receipt)('ST6', 'DELIVERY_ACK');
        expect(WhatsAppMessage::firstWhere('meta_message_id', 'ST6')->status)->toBe('read');
    });
});

it('queues parallel sends one gap after another instead of failing on the lock', function () {
    Sleep::fake();
    app(WhatsAppSettingsService::class)->updateSettings(['delay_between_messages' => '8', 'random_delay_enabled' => 'false']);
    $service = app(EvolutionRotatingSendService::class);

    // Six senders arriving at the same moment (the sleep is faked, so no real time passes).
    foreach (range(1, 6) as $i) {
        $service->waitBeforeNextGlobalSend();
    }

    $waits = [];
    Sleep::assertSlept(function ($duration) use (&$waits) {
        $waits[] = (int) round($duration->totalSeconds);

        return true;
    }, 5);
    expect($waits)->toBe([8, 16, 24, 32, 40]);
});

describe('Evolution address', function () {
    it('removes /manager from a pasted address, also one saved before', function () {
        expect(EvolutionApiClient::normalizeBaseUrl('https://evo.test/manager/'))->toBe('https://evo.test')
            ->and(EvolutionApiClient::normalizeBaseUrl('https://evo.test/manager/instance/x'))->toBe('https://evo.test')
            ->and(EvolutionApiClient::normalizeBaseUrl('https://evo.test/api'))->toBe('https://evo.test/api')
            ->and(EvolutionApiClient::normalizeBaseUrl('https://manager.evo.test'))->toBe('https://manager.evo.test');

        SystemSetting::set('evolution_base_url', 'https://evo.test/manager', 'string', 'whatsapp');
        expect(app(WhatsAppSettingsService::class)->getSettings()['evolution_base_url'])->toBe('https://evo.test');
    });

    it('never records a message as sent when a web page answers instead of the API', function () {
        Http::swap(new Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response("<!doctype html>\n<html></html>")]);
        WhatsAppAssistant::fake(['جواب']);
        $key = customerWrites('F1', 'سؤال؟');

        expect(fn () => answerNow($key))->toThrow(EvolutionApiException::class);
        expect(deliveredReplies())->toBe([]);
    });
});

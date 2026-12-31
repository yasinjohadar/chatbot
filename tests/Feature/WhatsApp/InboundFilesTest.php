<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Jobs\ProcessWhatsAppWebhookEventJob;
use App\Models\EvolutionInstance;
use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\AutoResponder\InboundMedia;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Files\Base64Document;

const F_STUDENT = '963988888888@s.whatsapp.net';
const F_GROUP = '120363000000000005@g.us';
const F_BOT = '963900000000@s.whatsapp.net';

beforeEach(function () {
    Queue::fake();
    Http::preventStrayRequests();
    Http::fake(['evo.test/*' => Http::response(['key' => ['id' => 'SENT-'.uniqid()]], 201)]);
    app(WhatsAppSettingsService::class)->updateSettings([
        'whatsapp_enabled' => 'true', 'auto_reply' => 'true', 'auto_reply_use_ai' => 'true', 'auto_reply_groups_enabled' => 'true',
        'auto_reply_web_search_enabled' => 'false', 'auto_reply_initial_delay_min' => '0', 'auto_reply_initial_delay_max' => '0',
        'auto_reply_typing_duration' => '0', 'auto_reply_contact_cooldown' => '1', 'delay_between_messages' => '0', 'random_delay_enabled' => 'false',
        'evolution_base_url' => 'https://evo.test', 'evolution_api_key' => 'key', 'evolution_instance_name' => 'support', 'evolution_rotation_enabled' => 'false',
    ]);
    EvolutionInstance::create(['instance_name' => 'support', 'owner_jid' => F_BOT, 'connection_status' => 'open']);
});

/** Receive a document (base64 inline, as with Evolution's "webhook base64") and run the reply. */
function sendFile(string $fileName, string $mime, string $bytes, ?string $caption = null, bool $group = false, array $mentions = []): void
{
    $doc = array_filter(['fileName' => $fileName, 'mimetype' => $mime, 'caption' => $caption, 'contextInfo' => $mentions ? ['mentionedJid' => $mentions] : null]);
    $message = $caption !== null
        ? ['documentWithCaptionMessage' => ['message' => ['documentMessage' => $doc]], 'base64' => base64_encode($bytes)]
        : ['documentMessage' => $doc, 'base64' => base64_encode($bytes)];

    $event = WhatsAppWebhookEvent::create(['event_id' => uniqid('evt', true), 'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => [
        'key' => array_filter(['remoteJid' => $group ? F_GROUP : F_STUDENT, 'fromMe' => false, 'id' => uniqid('F'), 'participant' => $group ? F_STUDENT : null]),
        'pushName' => 'Rami', 'message' => $message, 'messageTimestamp' => time(),
    ]]]);
    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(App\Services\WhatsApp\WebhookParser::class), app(WhatsAppAutoReplyService::class));

    $keys = [];
    Queue::assertPushed(ProcessWhatsAppAutoReplyJob::class, function ($job) use (&$keys) {
        $keys[] = $job->conversationKey;

        return true;
    });
    Cache::forget('auto_reply_cooldown:'.end($keys));
    app(WhatsAppAutoReplyService::class)->processConversation(end($keys));
}

it('reads a code file into the question, assuming "what is wrong?" without a caption', function () {
    WhatsAppAssistant::fake(['المتغير غير معرّف.']);

    sendFile('index.php', 'application/x-php', "<?php\necho \$name;\n");

    WhatsAppAssistant::assertPrompted(fn ($p) => str_contains($p->prompt, 'ما المشكلة في هذا الملف')
        && str_contains($p->prompt, "📎 الملف index.php:\n```php\n<?php\necho \$name;\n```"));
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/') && $r['text'] === 'المتغير غير معرّف.');
});

it('keeps the caption as the question and reads a log file', function () {
    WhatsAppAssistant::fake(['الحل.']);

    sendFile('laravel.log', 'text/plain', "[2026-12-18] production.ERROR: SQLSTATE[HY000] [2002]\n", 'لماذا يظهر هذا الخطأ؟');

    WhatsAppAssistant::assertPrompted(fn ($p) => str_starts_with($p->prompt, 'لماذا يظهر هذا الخطأ؟') && str_contains($p->prompt, "```\n[2026-12-18] production.ERROR"));
});

it('attaches a PDF as a document', function () {
    WhatsAppAssistant::fake(['حل الواجب.']);

    sendFile('homework.pdf', 'application/pdf', '%PDF-1.4 fake', 'حل السؤال الثاني');

    WhatsAppAssistant::assertPrompted(fn ($p) => $p->attachments->contains(fn ($a) => $a instanceof Base64Document)
        && str_contains($p->prompt, 'homework.pdf'));
});

it('apologises for an unsupported file sent alone in a private chat', function () {
    WhatsAppAssistant::fake(['لن يُستدعى']);

    sendFile('report.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'PK...');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/') && str_contains($r['text'], 'لا أستطيع قراءة هذا النوع'));
    WhatsAppAssistant::assertNeverPrompted();
});

it('stays silent for an unsupported file without a question in a group', function () {
    WhatsAppAssistant::fake(['لن يُستدعى']);

    sendFile('report.docx', 'application/msword', 'PK...', '@963900000000', group: true, mentions: [F_BOT]);

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/message/sendText/'));
    WhatsAppAssistant::assertNeverPrompted();
});

it('tells the assistant it cannot read the file when a question comes with it', function () {
    WhatsAppAssistant::fake(['أرسله كنص من فضلك.']);

    sendFile('report.docx', 'application/msword', 'PK...', '@963900000000 شوف التقرير', group: true, mentions: [F_BOT]);

    WhatsAppAssistant::assertPrompted(fn ($p) => str_contains($p->prompt, 'شوف التقرير') && str_contains($p->prompt, 'لا يمكن قراءته (report.docx)'));
});

it('answers a file in a group when the caption mentions the bot', function () {
    WhatsAppAssistant::fake(['الحل التقني.']);

    sendFile('app.js', 'text/javascript', "console.log(x)\n", '@963900000000 ما الخطأ؟', group: true, mentions: [F_BOT]);

    WhatsAppAssistant::assertPrompted(fn ($p) => str_contains($p->prompt, 'ما الخطأ؟') && str_contains($p->prompt, "```js\nconsole.log(x)"));
});

it('ignores files when file understanding is off', function () {
    app(WhatsAppSettingsService::class)->updateSettings(['auto_reply_files_enabled' => 'false']);
    WhatsAppAssistant::fake(['لن يُستدعى']);

    sendFile('index.php', 'application/x-php', "<?php echo 1;\n");

    WhatsAppAssistant::assertNeverPrompted();
});

it('keeps the head and tail of a very large text file', function () {
    $content = 'START'.str_repeat("line\n", 40000).'THE-REAL-ERROR';

    $fenced = InboundMedia::fenced('big.log', 'log', $content);

    expect(strlen($fenced))->toBeLessThan(InboundMedia::MAX_TEXT_BYTES + 500)
        ->and($fenced)->toContain('START')->toContain('THE-REAL-ERROR')->toContain('مقتطع');
});

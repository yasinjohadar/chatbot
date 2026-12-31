<?php

use App\Console\Commands\ExportEvalQuestionsCommand;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use Illuminate\Support\Facades\Storage;

it('removes mentions, phone numbers and e-mails', function () {
    expect(ExportEvalQuestionsCommand::anonymise('@963911111111 رقمي +963 944 123 456 وايميلي a.b@x.com، الإصدار 10.4.2'))
        ->toBe('@user رقمي [phone] وايميلي [email]، الإصدار 10.4.2');
});

it('exports anonymised technical questions with the bot replies', function () {
    Storage::fake('local');
    $chat = WhatsAppChat::forJid('support', '120363000000000001@g.us', true);
    $run = WhatsAppBotRun::create(['chat_id' => $chat->id, 'mode' => 'technical', 'is_group' => true, 'question' => 'لماذا يفشل composer install عند 0933123456؟', 'outcome' => 'answered', 'knowledge_hits' => 0, 'student_rating' => 'down']);
    WhatsAppBotRun::create(['mode' => 'customer', 'outcome' => 'answered', 'question' => 'كم الرسوم؟']);
    $contact = WhatsAppContact::findOrCreateByWaId('120363000000000001@g.us');
    $chat->messages()->create(['direction' => 'outbound', 'contact_id' => $contact->id, 'is_group' => true, 'source' => 'bot', 'bot_run_id' => $run->id, 'type' => 'text', 'body' => 'شغّل composer diagnose', 'status' => 'sent']);

    $this->artisan('whatsapp:export-eval-questions')->assertSuccessful();

    $file = collect(Storage::disk('local')->files('eval'))->sole();
    $rows = collect(explode("\n", trim(Storage::disk('local')->get($file))))->map(fn ($l) => json_decode($l, true));
    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toMatchArray(['question' => 'لماذا يفشل composer install عند [phone]؟', 'bot_reply' => 'شغّل composer diagnose', 'student_rating' => 'down']);
});

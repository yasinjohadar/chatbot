<?php

use App\Ai\Agents\WhatsAppAssistant;
use App\Ai\Tools\ToolActivity;
use App\Jobs\ProcessWhatsAppAutoReplyJob;
use App\Jobs\ProcessWhatsAppWebhookEventJob;
use App\Models\BotApprovedAnswer;
use App\Models\User;
use App\Models\WhatsAppBotRun;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use App\Services\BotKnowledge\EmbeddingService;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyPromptBuilder;
use App\Services\WhatsApp\AutoReply\WhatsAppAutoReplyService;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

const R_GROUP = '120363000000000009@g.us';
const R_ASKER = '963933333333@s.whatsapp.net';
const R_OTHER = '963944444444@s.whatsapp.net';

/** A bot reply (outbound message BOT-1) to a question, with its run. */
function botAnswered(bool $group = true): WhatsAppBotRun
{
    $chat = WhatsAppChat::forJid('support', $group ? R_GROUP : R_ASKER, $group);
    $contact = WhatsAppContact::findOrCreateByWaId(R_ASKER);
    $question = $chat->messages()->create(['direction' => 'inbound', 'contact_id' => $contact->id, 'is_group' => $group, 'sender_jid' => R_ASKER, 'source' => 'contact', 'type' => 'text', 'body' => 'سؤال', 'status' => 'delivered', 'meta_message_id' => 'Q-1']);
    $run = WhatsAppBotRun::create(['chat_id' => $chat->id, 'message_id' => $question->id, 'mode' => $group ? 'technical' : 'customer', 'is_group' => $group, 'question' => 'كيف أشغّل migrate؟', 'outcome' => 'answered', 'knowledge_hits' => 1]);
    $chat->messages()->create(['direction' => 'outbound', 'contact_id' => $contact->id, 'is_group' => $group, 'source' => 'bot', 'bot_run_id' => $run->id, 'type' => 'text', 'body' => 'شغّل php artisan migrate', 'status' => 'sent', 'meta_message_id' => 'BOT-1']);

    return $run;
}

function react(string $emoji, string $from = R_ASKER, bool $group = true, string $target = 'BOT-1'): void
{
    $event = WhatsAppWebhookEvent::create([
        'event_id' => uniqid('evt', true),
        'payload' => ['event' => 'messages.upsert', 'instance' => 'support', 'data' => [
            'key' => array_filter(['remoteJid' => $group ? R_GROUP : $from, 'fromMe' => false, 'id' => uniqid('R'), 'participant' => $group ? $from : null]),
            'message' => ['reactionMessage' => ['key' => ['remoteJid' => $group ? R_GROUP : $from, 'fromMe' => true, 'id' => $target], 'text' => $emoji]],
            'messageTimestamp' => time(),
        ]],
    ]);

    (new ProcessWhatsAppWebhookEventJob($event))->handle(app(App\Services\WhatsApp\WebhookParser::class), app(WhatsAppAutoReplyService::class));
}

beforeEach(function () {
    Queue::fake();
    app(WhatsAppSettingsService::class)->updateSettings(['whatsapp_enabled' => 'true', 'auto_reply' => 'true', 'auto_reply_use_ai' => 'true', 'auto_reply_groups_enabled' => 'true']);
});

it('records the asker\'s reaction as a rating, and removing it clears the rating', function () {
    $run = botAnswered();
    $messages = WhatsAppMessage::count();

    react('👎');
    expect($run->fresh()->student_rating)->toBe('down');

    react('👍🏽');
    expect($run->fresh()->student_rating)->toBe('up');

    react('');
    expect($run->fresh()->student_rating)->toBeNull()
        // Reactions are never stored as messages nor answered.
        ->and(WhatsAppMessage::count())->toBe($messages);
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);
});

it('ignores reactions from other group members, unrelated emojis and non-bot messages', function () {
    $run = botAnswered();

    react('👎', R_OTHER);
    react('😂');
    react('👎', target: 'Q-1');

    expect($run->fresh()->student_rating)->toBeNull();
});

it('accepts the reaction in a private chat', function () {
    $run = botAnswered(group: false);

    react('❤️', group: false);

    expect($run->fresh()->student_rating)->toBe('up');
    Queue::assertNotPushed(ProcessWhatsAppAutoReplyJob::class);
});

describe('approved answers', function () {
    beforeEach(function () {
        // Fake embeddings: "migrate" questions point one way, anything else the other.
        $this->mock(EmbeddingService::class, function ($mock) {
            $mock->shouldReceive('embed')->andReturnUsing(fn (string $t) => str_contains($t, 'migrate') ? [1.0, 0.0] : [0.0, 1.0]);
            $mock->shouldReceive('cosineSimilarity')->andReturnUsing(fn ($a, $b) => $a[0] * $b[0] + $a[1] * $b[1]);
        });
        $this->mock(App\Services\BotKnowledge\KnowledgeRetriever::class, function ($mock) {
            $mock->shouldReceive('retrieve')->andReturn(collect());
            $mock->shouldReceive('formatForPrompt')->andReturn('');
        });
    });

    function approve(string $audience, bool $active = true): BotApprovedAnswer
    {
        return BotApprovedAnswer::create(['question' => 'كيف أشغل migrate؟', 'answer' => 'استخدم: php artisan migrate --force', 'audience' => $audience, 'is_active' => $active, 'embedding' => [1.0, 0.0], 'embedding_model' => 'x']);
    }

    it('injects a matching approved answer first, for its audience only', function () {
        $answer = approve('technical');
        $builder = app(WhatsAppAutoReplyPromptBuilder::class);

        $activity = new ToolActivity;
        $tech = $builder->buildAgentInstructions('technical', [], 'ما أمر migrate في Laravel؟', false, null, $activity);
        expect($tech)->toStartWith('=== أجوبة معتمدة من الفريق')->toContain('php artisan migrate --force')
            ->and($activity->approvedAnswerIds)->toBe([$answer->id])
            ->and($activity->knowledgeHits)->toBe(1);

        expect($builder->buildAgentInstructions('customer', [], 'ما أمر migrate؟', false))->not->toContain('أجوبة معتمدة')
            ->and($builder->buildAgentInstructions('technical', [], 'سؤال آخر تماماً', false))->not->toContain('أجوبة معتمدة');

        $answer->update(['is_active' => false]);
        expect($builder->buildAgentInstructions('technical', [], 'ما أمر migrate؟', false))->not->toContain('أجوبة معتمدة');
    });

    it('counts usage on real replies only and logs it on the run', function () {
        $answer = approve('both');
        WhatsAppAssistant::fake(['الجواب']);
        $run = botAnswered(group: false);

        // Dashboard test reply: no usage.
        app(App\Services\WhatsApp\AutoResponder\AssistantRunner::class)->reply('customer', 'migrate؟', [], []);
        expect($answer->fresh()->usage_count)->toBe(0);

        // Real reply path.
        $reply = app(App\Services\WhatsApp\AutoResponder\AssistantRunner::class)->reply('customer', 'migrate؟', [], []);
        $logged = app(App\Services\WhatsApp\AutoResponder\BotRunRecorder::class)->record($run->chat, null, 'customer', 'migrate؟', $reply);

        expect($answer->fresh()->usage_count)->toBe(1)
            ->and($logged->approved_answer_ids)->toBe([$answer->id]);
    });

    describe('admin pages', function () {
        beforeEach(function () {
            $this->withoutVite();
            $this->admin = User::factory()->create();
            $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        });

        it('lists replies needing review and turns a correction into an indexed approved answer', function () {
            $run = botAnswered();
            $run->update(['student_rating' => 'down']);
            $fine = WhatsAppBotRun::create(['mode' => 'technical', 'outcome' => 'answered', 'knowledge_hits' => 3, 'question' => 'جيد']);

            $this->actingAs($this->admin)->get(route('admin.whatsapp-review.index'))
                ->assertInertia(fn (Assert $page) => $page->component('WhatsApp/Review')
                    ->has('runs.data', 1)
                    ->where('runs.data.0.id', $run->id)
                    ->where('runs.data.0.reason', 'rated_down')
                    ->where('runs.data.0.audience', 'technical')
                    ->where('runs.data.0.replies.0.text', 'شغّل php artisan migrate')
                    ->where('counts.rated_down', 1));

            $this->actingAs($this->admin)->post(route('admin.whatsapp-review.correct', $run), [
                'question' => 'كيف أشغّل migrate في الإنتاج؟',
                'answer' => 'php artisan migrate --force',
                'audience' => 'technical',
            ])->assertSessionHas('success');

            $answer = BotApprovedAnswer::sole();
            expect($answer->source_run_id)->toBe($run->id)
                ->and($answer->isIndexed())->toBeTrue()
                ->and($run->fresh()->review_action)->toBe('corrected')
                ->and($run->fresh()->reviewed_by)->toBe($this->admin->id);

            // Reviewed runs leave the pending list.
            $this->actingAs($this->admin)->get(route('admin.whatsapp-review.index'))
                ->assertInertia(fn (Assert $page) => $page->has('runs.data', 0));
        });

        it('marks a reply as fine or dismissed', function () {
            $run = botAnswered();
            $run->update(['outcome' => 'failed']);

            $this->actingAs($this->admin)->post(route('admin.whatsapp-review.mark', $run), ['action' => 'ok'])->assertSessionHas('success');
            expect($run->fresh()->review_action)->toBe('ok');

            $this->actingAs($this->admin)->post(route('admin.whatsapp-review.mark', $run), ['action' => 'nope'])->assertSessionHasErrors('action');
        });

        it('manages approved answers and re-indexes when the question changes', function () {
            $this->actingAs($this->admin)->post(route('admin.bot-knowledge.approved-answers.store'), [
                'question' => 'سؤال عام', 'answer' => 'جواب', 'audience' => 'both', 'is_active' => true,
            ])->assertRedirect(route('admin.bot-knowledge.approved-answers.index'));
            $answer = BotApprovedAnswer::sole();
            expect($answer->embedding)->toEqual([0, 1]);

            $this->actingAs($this->admin)->put(route('admin.bot-knowledge.approved-answers.update', $answer), [
                'question' => 'كيف أعمل migrate؟', 'answer' => 'جواب', 'audience' => 'technical', 'is_active' => true,
            ]);
            expect($answer->fresh()->embedding)->toEqual([1, 0])->and($answer->fresh()->audience)->toBe('technical');

            $this->actingAs($this->admin)->get(route('admin.bot-knowledge.approved-answers.index', ['q' => 'migrate']))
                ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/ApprovedAnswers/Index')->has('answers.data', 1)->where('answers.data.0.indexed', true));

            $this->actingAs($this->admin)->post(route('admin.bot-knowledge.approved-answers.toggle-active', $answer));
            expect($answer->fresh()->is_active)->toBeFalse();

            $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.approved-answers.destroy', $answer));
            expect(BotApprovedAnswer::count())->toBe(0);
        });

        it('keeps the answer and warns when indexing fails', function () {
            $this->mock(EmbeddingService::class)->shouldReceive('embed')->andReturnNull();

            $this->actingAs($this->admin)->post(route('admin.bot-knowledge.approved-answers.store'), ['question' => 'س', 'answer' => 'ج', 'audience' => 'both'])
                ->assertSessionHas('warning');

            expect(BotApprovedAnswer::sole()->isIndexed())->toBeFalse();
        });

        it('shows student satisfaction on the stats page', function () {
            botAnswered()->update(['student_rating' => 'up']);
            WhatsAppBotRun::create(['mode' => 'customer', 'outcome' => 'answered', 'knowledge_hits' => 1, 'student_rating' => 'down', 'question' => 'x']);

            $this->actingAs($this->admin)->get(route('admin.whatsapp-stats.index'))
                ->assertInertia(fn (Assert $page) => $page->where('failures.satisfaction', 50)
                    ->where('failures.rated_down', 1)
                    ->where('failures.rows.0.reason', 'rated_down'));
        });

        it('is for admins only', function () {
            $user = User::factory()->create();
            $this->actingAs($user)->get(route('admin.whatsapp-review.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.bot-knowledge.approved-answers.index'))->assertForbidden();
        });
    });
});

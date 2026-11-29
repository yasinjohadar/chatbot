<?php

use App\Jobs\SyncKnowledgeSourceJob;
use App\Models\BotDomain;
use App\Models\BotKnowledgeDocument;
use App\Models\BotKnowledgeSource;
use App\Models\BotMarketingFact;
use App\Models\BotTopic;
use App\Models\User;
use App\Services\BotKnowledge\KnowledgeRetriever;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Queue::fake();
    Storage::fake('local');

    // Routes are guarded by `role:admin`.
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
});

it('forbids non-admin users', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.bot-knowledge.domains.index'))
        ->assertForbidden();
});

/* -------------------------------- Domains -------------------------------- */

it('renders the domains pages', function () {
    $domain = BotDomain::create(['name' => 'القبول', 'description' => 'desc', 'sort_order' => 2, 'is_active' => true]);
    BotTopic::create(['bot_domain_id' => $domain->id, 'name' => 'رسوم', 'is_active' => true]);

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.domains.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Domains/Index')
            ->has('domains.data', 1)
            ->where('domains.data.0.name', 'القبول')
            ->where('domains.data.0.topics_count', 1)
            ->where('domains.data.0.is_active', true));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.domains.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/Domains/Form')->missing('domain'));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.domains.edit', $domain))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Domains/Form')
            ->where('domain.id', $domain->id)
            ->where('domain.sort_order', 2));
});

it('stores, updates, toggles and deletes a domain', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.domains.store'), ['name' => 'D1', 'description' => '', 'sort_order' => '', 'is_active' => false])
        ->assertRedirect(route('admin.bot-knowledge.domains.index'));

    $domain = BotDomain::where('name', 'D1')->firstOrFail();
    expect($domain->is_active)->toBeFalse()->and($domain->sort_order)->toBe(0);

    $this->actingAs($this->admin)
        ->put(route('admin.bot-knowledge.domains.update', $domain), ['name' => 'D2', 'sort_order' => '5', 'is_active' => true])
        ->assertRedirect(route('admin.bot-knowledge.domains.index'));
    expect($domain->fresh())->name->toBe('D2')->is_active->toBeTrue()->sort_order->toBe(5);

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.domains.toggle-active', $domain))->assertSessionHas('success');
    expect($domain->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.domains.store'), ['name' => ''])->assertSessionHasErrors('name');

    $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.domains.destroy', $domain))
        ->assertRedirect(route('admin.bot-knowledge.domains.index'));
    expect(BotDomain::count())->toBe(0);
});

/* --------------------------------- Topics -------------------------------- */

it('renders the topics pages', function () {
    $domain = BotDomain::create(['name' => 'Dom', 'is_active' => true]);
    $topic = BotTopic::create(['bot_domain_id' => $domain->id, 'name' => 'T', 'keywords' => ['a', 'b'], 'is_active' => true]);

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.topics.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Topics/Index')
            ->where('topics.data.0.domain_name', 'Dom')
            ->where('topics.data.0.keywords_excerpt', 'a، b'));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.topics.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/Topics/Form')->has('domains', 1));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.topics.edit', $topic))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Topics/Form')
            ->where('topic.keywords', 'a, b')
            ->where('topic.bot_domain_id', $domain->id));
});

it('stores, updates, toggles and deletes a topic', function () {
    $domain = BotDomain::create(['name' => 'Dom', 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.topics.store'), [
            'bot_domain_id' => (string) $domain->id,
            'name' => 'Fees',
            'keywords' => "fee, price\ncost",
            'reply_guidelines' => '',
            'sort_order' => '0',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.bot-knowledge.topics.index'));

    $topic = BotTopic::where('name', 'Fees')->firstOrFail();
    expect($topic->keywords)->toBe(['fee', 'price', 'cost']);

    $this->actingAs($this->admin)
        ->put(route('admin.bot-knowledge.topics.update', $topic), ['bot_domain_id' => $domain->id, 'name' => 'Fees 2', 'keywords' => '', 'is_active' => false])
        ->assertRedirect(route('admin.bot-knowledge.topics.index'));
    expect($topic->fresh())->name->toBe('Fees 2')->is_active->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.topics.toggle-active', $topic))->assertSessionHas('success');
    expect($topic->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.topics.destroy', $topic))
        ->assertRedirect(route('admin.bot-knowledge.topics.index'));
    expect(BotTopic::count())->toBe(0);
});

/* ---------------------------- Marketing facts ---------------------------- */

it('renders the marketing facts pages', function () {
    $fact = BotMarketingFact::create(['title' => 'Offer', 'exact_text' => 'Exact', 'priority' => 3, 'starts_at' => '2026-01-01', 'is_active' => true]);

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.marketing-facts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/MarketingFacts/Index')
            ->where('facts.data.0.title', 'Offer')
            ->where('facts.data.0.starts_at', '2026-01-01')
            ->where('facts.data.0.ends_at', null));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.marketing-facts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/MarketingFacts/Form'));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.marketing-facts.edit', $fact))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/MarketingFacts/Form')
            ->where('fact.exact_text', 'Exact')
            ->where('fact.starts_at', '2026-01-01'));
});

it('stores, updates, toggles and deletes a marketing fact', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.marketing-facts.store'), ['title' => 'F', 'exact_text' => 'X', 'priority' => '', 'starts_at' => '', 'ends_at' => '', 'is_active' => true])
        ->assertRedirect(route('admin.bot-knowledge.marketing-facts.index'));

    $fact = BotMarketingFact::where('title', 'F')->firstOrFail();
    expect($fact->priority)->toBe(0)->and($fact->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->put(route('admin.bot-knowledge.marketing-facts.update', $fact), ['title' => 'F2', 'exact_text' => 'Y', 'starts_at' => '2026-02-01', 'ends_at' => '2026-01-01'])
        ->assertSessionHasErrors('ends_at');

    $this->actingAs($this->admin)
        ->put(route('admin.bot-knowledge.marketing-facts.update', $fact), ['title' => 'F2', 'exact_text' => 'Y', 'priority' => '9', 'is_active' => false])
        ->assertRedirect(route('admin.bot-knowledge.marketing-facts.index'));
    expect($fact->fresh())->title->toBe('F2')->priority->toBe(9)->is_active->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.marketing-facts.toggle-active', $fact))->assertSessionHas('success');
    expect($fact->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.marketing-facts.destroy', $fact))
        ->assertRedirect(route('admin.bot-knowledge.marketing-facts.index'));
    expect(BotMarketingFact::count())->toBe(0);
});

/* -------------------------------- Documents ------------------------------- */

it('renders the documents pages', function () {
    BotKnowledgeDocument::create(['title' => 'Guide', 'file_path' => 'bot-knowledge-documents/a.md', 'mime' => 'text/markdown', 'status' => 'processed', 'extracted_text' => 'hello']);

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.documents.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Documents/Index')
            ->where('documents.data.0.extension', 'MD')
            ->where('documents.data.0.status', 'processed')
            ->where('documents.data.0.notes', '5 حرف مستخرج'));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.documents.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/Documents/Create'));
});

it('uploads, reprocesses and deletes a document', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.documents.store'), [
            'title' => 'Prices',
            'file' => UploadedFile::fake()->createWithContent('prices.txt', 'Price is 100'),
        ])
        ->assertRedirect(route('admin.bot-knowledge.documents.index'));

    $document = BotKnowledgeDocument::where('title', 'Prices')->firstOrFail();
    expect($document->status)->toBe(BotKnowledgeDocument::STATUS_PROCESSED);
    Storage::disk('local')->assertExists($document->file_path);
    Queue::assertPushed(SyncKnowledgeSourceJob::class);

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.documents.reprocess', $document))->assertSessionHas('success');

    $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.documents.destroy', $document))
        ->assertRedirect(route('admin.bot-knowledge.documents.index'));
    expect(BotKnowledgeDocument::count())->toBe(0);
    Storage::disk('local')->assertMissing($document->file_path);
});

/* --------------------------------- Sources -------------------------------- */

it('renders the sources pages', function () {
    $domain = BotDomain::create(['name' => 'Dom', 'is_active' => true]);
    $source = BotKnowledgeSource::create([
        'name' => 'Docs', 'type' => 'site', 'source_uri' => 'https://docs.example.com', 'bot_domain_id' => $domain->id,
        'is_active' => false, 'max_pages' => 10, 'refresh_hours' => 24, 'sync_status' => 'ready', 'pages_count' => 1, 'chunks_count' => 0,
    ]);
    $source->pages()->create(['url' => 'https://docs.example.com/a', 'title' => 'Page A', 'content' => 'abcd', 'content_hash' => md5('abcd'), 'status' => 'ready']);

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.sources.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Sources/Index')
            ->where('sources.data.0.name', 'Docs')
            ->where('sources.data.0.domain_name', 'Dom')
            ->where('sources.data.0.type_label', 'موقع توثيق')
            ->where('sources.data.0.is_active', false)
            ->where('sources.data.0.last_synced_human', null));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.sources.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/Sources/Create')->has('domains', 1));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.sources.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Sources/Show')
            ->where('source.name', 'Docs')
            ->where('chunksCount', 0)
            ->has('pages', 1)
            ->where('pages.0.length', 4));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.sources.edit', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Sources/Edit')
            ->where('source.type', 'site')
            ->where('source.max_pages', 10));

    $this->actingAs($this->admin)->get(route('admin.bot-knowledge.sources.preview-form'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BotKnowledge/Sources/PreviewForm'));
});

it('stores url and upload sources, updates, syncs and deletes them', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.sources.store'), [
            'name' => 'Site', 'type' => 'site', 'source_uri' => 'https://docs.example.com/', 'bot_domain_id' => '',
            'max_pages' => '20', 'refresh_hours' => '48', 'is_active' => '1', 'sync_now' => '0',
        ])
        ->assertRedirect(route('admin.bot-knowledge.sources.index'));

    $site = BotKnowledgeSource::where('name', 'Site')->firstOrFail();
    expect($site->max_pages)->toBe(20)->and($site->is_active)->toBeTrue();
    Queue::assertNotPushed(SyncKnowledgeSourceJob::class);

    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.sources.store'), ['name' => 'Bad', 'type' => 'url', 'source_uri' => ''])
        ->assertSessionHasErrors('source_uri');

    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.sources.store'), [
            'name' => 'File', 'type' => 'upload', 'file' => UploadedFile::fake()->createWithContent('kb.md', '# KB'),
            'is_active' => '1', 'sync_now' => '1',
        ])
        ->assertRedirect(route('admin.bot-knowledge.sources.index'));

    $upload = BotKnowledgeSource::where('name', 'File')->firstOrFail();
    expect($upload->meta['document_id'] ?? null)->not->toBeNull();
    Queue::assertPushed(SyncKnowledgeSourceJob::class, 1);

    $this->actingAs($this->admin)
        ->put(route('admin.bot-knowledge.sources.update', $site), [
            'name' => 'Site 2', 'source_uri' => 'https://docs.example.com/v2', 'bot_domain_id' => '', 'max_pages' => '30', 'refresh_hours' => '24', 'is_active' => false,
        ])
        ->assertRedirect(route('admin.bot-knowledge.sources.index'));
    expect($site->fresh())->name->toBe('Site 2')->max_pages->toBe(30)->is_active->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.bot-knowledge.sources.sync', $site))->assertSessionHas('success');
    Queue::assertPushed(SyncKnowledgeSourceJob::class, 2);

    $this->actingAs($this->admin)->delete(route('admin.bot-knowledge.sources.destroy', $upload))
        ->assertRedirect(route('admin.bot-knowledge.sources.index'));
    expect(BotKnowledgeSource::find($upload->id))->toBeNull()
        ->and(BotKnowledgeDocument::count())->toBe(0);
});

it('renders the retrieval preview without calling embeddings', function () {
    $this->mock(KnowledgeRetriever::class, function ($mock) {
        $mock->shouldReceive('retrieve')->once()->andReturn(collect());
        $mock->shouldReceive('formatForPrompt')->once()->andReturn('');
    });

    $this->actingAs($this->admin)
        ->post(route('admin.bot-knowledge.sources.preview'), ['question' => 'What is a list?'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BotKnowledge/Sources/Preview')
            ->where('question', 'What is a list?')
            ->has('chunks', 0)
            ->where('formatted', ''));

    $this->actingAs($this->admin)
        ->from(route('admin.bot-knowledge.sources.preview-form'))
        ->post(route('admin.bot-knowledge.sources.preview'), ['question' => ''])
        ->assertRedirect(route('admin.bot-knowledge.sources.preview-form'))
        ->assertSessionHasErrors('question');
});

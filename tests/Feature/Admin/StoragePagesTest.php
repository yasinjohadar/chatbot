<?php

use App\Models\AppStorageConfig;
use App\Models\Media;
use App\Models\MediaConversion;
use App\Models\StorageDiskMapping;
use App\Models\StorageSyncDeadLetter;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
    Queue::fake();

    $permissions = collect([
        'media-list', 'media-show', 'media-delete', 'media-sync', 'media-dead-letters',
        'media-monitoring-view',
        'storage-migration-view', 'storage-migration-run',
        'storage-settings-view', 'storage-settings-edit',
    ])->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo($permissions);
    $this->actingAs($this->admin);

    // A migration seeds a default local config + disk mappings; start from a clean slate.
    StorageDiskMapping::query()->delete();
    AppStorageConfig::query()->delete();
});

function makeStorageConfig(array $attributes = []): AppStorageConfig
{
    return AppStorageConfig::create(array_merge([
        'name' => 'Local disk',
        'driver' => 'local',
        'config' => ['path' => 'public'],
        'is_active' => true,
        'priority' => 1,
        'redundancy' => false,
    ], $attributes));
}

function makeMedia(array $attributes = []): Media
{
    return Media::create(array_merge([
        'disk' => 'public',
        'path' => 'images/'.uniqid().'.jpg',
        'provider' => 'local',
        'visibility' => 'public',
        'mime_type' => 'image/jpeg',
        'extension' => 'jpg',
        'size' => 2048,
        'checksum' => md5(uniqid()),
        'is_synced' => false,
        'sync_status' => 'pending',
        'reference_count' => 1,
    ], $attributes));
}

// ---------------------------------------------------------------- storage configs

it('lists storage configs', function () {
    makeStorageConfig(['name' => 'Primary S3', 'driver' => 's3', 'config' => ['access_key_id' => 'a', 'secret_access_key' => 'b', 'bucket' => 'c']]);

    $this->get(route('admin.storage.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Configs/Index')
            ->has('configs', 1)
            ->where('configs.0.name', 'Primary S3')
            ->where('configs.0.driver_label', 'Amazon S3')
            ->where('stats.total', 1));
});

it('renders the create form with drivers', function () {
    $this->get(route('admin.storage.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Configs/Form')
            ->has('drivers', count(AppStorageConfig::DRIVERS))
            ->missing('config'));
});

it('stores a storage config with boolean flags', function () {
    $this->post(route('admin.storage.store'), [
        'name' => 'New S3',
        'driver' => 's3',
        'config' => ['access_key_id' => 'AKIA', 'secret_access_key' => 'secret', 'bucket' => 'files', 'region' => 'us-east-1'],
        'priority' => '3',
        'file_types' => ['image'],
        'is_active' => false,
        'redundancy' => true,
        'pricing_config' => ['storage_cost_per_gb' => '0.02', 'upload_cost_per_gb' => '', 'download_cost_per_gb' => ''],
        'monthly_budget' => '',
        'cost_alert_threshold' => '',
    ])->assertRedirect(route('admin.storage.index'))->assertSessionHas('success');

    $config = AppStorageConfig::where('name', 'New S3')->firstOrFail();
    expect($config->is_active)->toBeFalse()
        ->and($config->redundancy)->toBeTrue()
        ->and($config->priority)->toBe(3)
        ->and($config->file_types)->toBe(['image'])
        ->and($config->getDecryptedConfig()['bucket'])->toBe('files');
});

it('rejects a cloud config without required credentials', function () {
    $this->from(route('admin.storage.create'))
        ->post(route('admin.storage.store'), ['name' => 'Broken', 'driver' => 's3', 'config' => ['bucket' => 'x']])
        ->assertRedirect(route('admin.storage.create'))
        ->assertSessionHasErrors('config');
});

it('renders the edit form without secrets and keeps them on update', function () {
    $config = makeStorageConfig([
        'name' => 'Edit me',
        'driver' => 's3',
        'config' => ['access_key_id' => 'AKIA', 'secret_access_key' => 'top-secret', 'bucket' => 'old'],
    ]);

    $this->get(route('admin.storage.edit', $config))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Configs/Form')
            ->where('config.name', 'Edit me')
            ->where('config.values.bucket', 'old')
            ->missing('config.values.secret_access_key'));

    $this->put(route('admin.storage.update', $config), [
        'name' => 'Edited',
        'driver' => 's3',
        'config' => ['access_key_id' => 'AKIA', 'secret_access_key' => '', 'bucket' => 'new'],
        'priority' => '0',
        'is_active' => true,
        'redundancy' => false,
    ])->assertRedirect(route('admin.storage.index'));

    $config->refresh();
    expect($config->name)->toBe('Edited')
        ->and($config->getDecryptedConfig()['bucket'])->toBe('new')
        ->and($config->getDecryptedConfig()['secret_access_key'])->toBe('top-secret');
});

it('deletes an unused storage config', function () {
    $config = makeStorageConfig();

    $this->delete(route('admin.storage.destroy', $config))->assertRedirect(route('admin.storage.index'));

    $this->assertDatabaseMissing('app_storage_configs', ['id' => $config->id]);
});

it('validates test-connection input as JSON', function () {
    $this->postJson(route('admin.storage.test-connection'), ['driver' => 's3', 'config' => ['bucket' => 'x']])
        ->assertStatus(422)
        ->assertJson(['success' => false]);
});

it('renders storage analytics', function () {
    $config = makeStorageConfig(['name' => 'Analytics disk']);

    $this->get(route('admin.storage.analytics'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Configs/Analytics')
            ->has('configs', 1)
            ->where('stats', null));

    $this->get(route('admin.storage.analytics', ['config_id' => $config->id, 'period' => 'week']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.period', 'week')
            ->where('stats.stored', '0.00 GB')
            ->where('stats.cost', '$0.00'));
});

// ---------------------------------------------------------------- disk mappings

it('lists, creates, updates and deletes disk mappings', function () {
    $primary = makeStorageConfig(['name' => 'Primary']);
    $fallback = makeStorageConfig(['name' => 'Fallback']);

    $this->get(route('admin.storage-disk-mappings.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storage/DiskMappings/Form')->has('storages', 2));

    $this->post(route('admin.storage-disk-mappings.store'), [
        'disk_name' => 'images',
        'label' => 'Images',
        'primary_storage_id' => $primary->id,
        'fallback_storage_ids' => [$fallback->id],
        'file_types' => [],
        'is_active' => false,
    ])->assertRedirect(route('admin.storage-disk-mappings.index'));

    $mapping = StorageDiskMapping::where('disk_name', 'images')->firstOrFail();
    expect($mapping->is_active)->toBeFalse();

    $this->get(route('admin.storage-disk-mappings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/DiskMappings/Index')
            ->has('mappings', 1)
            ->where('mappings.0.primary_storage', 'Primary'));

    $this->get(route('admin.storage-disk-mappings.edit', $mapping))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/DiskMappings/Form')
            ->where('mapping.fallback_storage_ids', [$fallback->id]));

    $this->put(route('admin.storage-disk-mappings.update', $mapping), [
        'disk_name' => 'images',
        'label' => 'Renamed',
        'primary_storage_id' => $primary->id,
        'fallback_storage_ids' => [],
        'is_active' => true,
    ])->assertRedirect(route('admin.storage-disk-mappings.index'));

    expect($mapping->refresh()->label)->toBe('Renamed')->and($mapping->is_active)->toBeTrue();

    $this->delete(route('admin.storage-disk-mappings.destroy', $mapping))->assertRedirect(route('admin.storage-disk-mappings.index'));
    $this->assertDatabaseMissing('storage_disk_mappings', ['id' => $mapping->id]);
});

// ---------------------------------------------------------------- migration & settings

it('renders the storage migration page', function () {
    $this->get(route('admin.storage-migration.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Migration/Index')
            ->where('analysis.total_files', 0)
            ->has('batches')
            ->has('fallbackDisk'));
});

it('renders and updates storage settings', function () {
    $this->get(route('admin.settings.storage.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storage/Settings')
            ->has('settings.storage_driver_mode')
            ->has('driverModes', 5));

    $this->put(route('admin.settings.storage.update'), [
        'storage_driver_mode' => 'local_only',
        'storage_fallback_disk' => 'public',
        'storage_default_cloud_disk' => '',
        'storage_sync_queue' => 'storage-sync',
        'storage_sync_retries' => '2',
        'storage_sync_backoff_seconds' => '30',
        'storage_max_upload_size_mb' => '100',
        'storage_retention_days' => '15',
        'storage_media_presigned_urls' => false,
        'storage_log_uploads' => true,
    ])->assertRedirect(route('admin.settings.storage.index'))->assertSessionHas('success');

    // (Re-reading through the page would hit the cached controller instance of the GET route in tests.)
    expect(app(\App\Services\StorageSettingsService::class)->getSettings())
        ->toMatchArray(['storage_driver_mode' => 'local_only', 'storage_retention_days' => 15, 'storage_media_presigned_urls' => false]);
});

// ---------------------------------------------------------------- media

it('lists media with filters', function () {
    makeMedia(['path' => 'images/findable.jpg']);
    makeMedia(['path' => 'docs/other.pdf', 'mime_type' => 'application/pdf', 'extension' => 'pdf']);

    $this->get(route('admin.media.index', ['search' => 'findable']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Media/Index')
            ->has('media.data', 1)
            ->where('media.data.0.path', 'images/findable.jpg')
            ->where('media.data.0.size_formatted', '2 KB')
            ->where('stats.total', 2)
            ->where('stats.filtered', 1)
            ->where('filters.search', 'findable'));
});

it('shows a media file', function () {
    $media = makeMedia();
    MediaConversion::create(['media_id' => $media->id, 'type' => 'optimize', 'status' => 'failed', 'attempts' => 1, 'error' => 'boom']);

    $this->get(route('admin.media.show', $media))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Media/Show')
            ->where('medium.id', $media->id)
            ->has('conversions', 1)
            ->where('conversions.0.can_retry', true));
});

it('soft deletes and syncs media', function () {
    $media = makeMedia();

    $this->from(route('admin.media.index'))->post(route('admin.media.sync', $media))->assertRedirect(route('admin.media.index'));
    $this->from(route('admin.media.index'))->delete(route('admin.media.soft-delete', $media))->assertRedirect(route('admin.media.index'));

    expect($media->refresh()->deleted_at)->not->toBeNull();
});

it('renders conversions, dead letters, orphans and monitoring pages', function () {
    $media = makeMedia(['reference_count' => 0]);
    $conversion = MediaConversion::create(['media_id' => $media->id, 'type' => 'optimize', 'status' => 'failed', 'attempts' => 1, 'error' => 'boom']);
    StorageSyncDeadLetter::create(['file_path' => 'a.jpg', 'target_disk' => 'images', 'error' => 'x', 'attempts' => 3, 'resolved' => false]);

    $this->get(route('admin.media.conversions'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Media/Conversions')->has('conversions.data', 1)->where('stats.failed', 1));

    $this->get(route('admin.media.dead-letters'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Media/DeadLetters')->has('deadLetters.data', 1)->where('stats.unresolved', 1));

    $this->get(route('admin.media.orphans'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Media/Orphans')->has('orphans.data', 1)->where('stats.total_size', '2 KB'));

    $this->get(route('admin.media-monitoring.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Media/Monitoring')
            ->where('data.recent_failures.0.id', $conversion->id)
            ->has('data.overview'));
});

it('resolves dead letters and deletes conversions', function () {
    $media = makeMedia();
    $conversion = MediaConversion::create(['media_id' => $media->id, 'type' => 'optimize', 'status' => 'completed', 'attempts' => 1]);
    $dl = StorageSyncDeadLetter::create(['file_path' => 'a.jpg', 'target_disk' => 'images', 'error' => 'x', 'attempts' => 3, 'resolved' => false]);

    $this->from(route('admin.media.dead-letters'))->post(route('admin.media.dead-letters.resolve-all'))->assertRedirect(route('admin.media.dead-letters'));
    expect($dl->refresh()->resolved)->toBeTrue();

    $this->from(route('admin.media.conversions'))->delete(route('admin.media.delete-conversion', $conversion))->assertRedirect(route('admin.media.conversions'));
    $this->assertDatabaseMissing('media_conversions', ['id' => $conversion->id]);
});

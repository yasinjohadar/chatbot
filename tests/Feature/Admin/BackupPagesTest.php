<?php

use App\Jobs\CreateBackupJob;
use App\Models\AppStorageConfig;
use App\Models\Backup;
use App\Models\BackupLog;
use App\Models\BackupSchedule;
use App\Models\User;
use App\Services\Backup\BackupService;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->withoutVite();

    $permissions = collect([
        'backup-list', 'backup-create', 'backup-download', 'backup-restore', 'backup-delete', 'backup-run',
        'backup-schedule-list', 'backup-schedule-create', 'backup-schedule-edit', 'backup-schedule-delete', 'backup-schedule-execute',
        'backup-settings-view', 'backup-settings-edit',
    ])->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo($permissions);

    $this->storage = AppStorageConfig::create([
        'name' => 'Local Disk',
        'driver' => 'local',
        'config' => ['root' => storage_path('app/backups-test')],
        'is_active' => true,
        'priority' => 1,
    ]);

    config(['backup.queue' => true, 'backup.sync_in_local' => false]);
});

function makeBackup(array $attributes = []): Backup
{
    return Backup::create(array_merge([
        'name' => 'nightly_db',
        'type' => 'manual',
        'backup_type' => 'database',
        'storage_driver' => 'local',
        'storage_config_id' => test()->storage->id,
        'compression_type' => 'zip',
        'status' => 'completed',
        'file_size' => 2048,
        'retention_days' => 30,
    ], $attributes));
}

function makeSchedule(array $attributes = []): BackupSchedule
{
    return BackupSchedule::create(array_merge([
        'name' => 'Daily DB',
        'backup_type' => 'database',
        'frequency' => 'daily',
        'time' => '02:00:00',
        'storage_config_id' => test()->storage->id,
        'storage_drivers' => ['local'],
        'compression_types' => ['zip'],
        'retention_days' => 7,
        'is_active' => true,
        'created_by' => test()->admin->id,
    ], $attributes));
}

it('lists backups with filters as an Inertia page', function () {
    makeBackup(['name' => 'done_one']);
    makeBackup(['name' => 'failed_one', 'status' => 'failed']);

    $this->actingAs($this->admin)
        ->get(route('admin.backups.index', ['status' => 'failed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Backups/Index')
            ->has('backups.data', 1)
            ->where('backups.data.0.name', 'failed_one')
            ->where('backups.data.0.backup_type_label', 'قاعدة البيانات')
            ->where('filters.status', 'failed')
            ->where('stats.total', 2)
            ->where('stats.filtered', 1)
            ->where('storageConfigs', fn ($configs) => collect($configs)->pluck('value')->contains($this->storage->id))
            ->has('statuses')
            ->has('backupTypes'));
});

it('renders the create backup page with options and scope form', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.backups.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Backups/Create')
            ->has('backupTypes', 4)
            ->has('compressionTypes', 3)
            ->where('storageConfigs', fn ($configs) => collect($configs)->pluck('label')->contains('Local Disk (Local Storage)'))
            ->where('scopeForm.initial.scope_preset', 'standard')
            ->has('scopeForm.presets')
            ->has('defaultName'));
});

it('stores a manual backup and queues the job', function () {
    Queue::fake();

    $this->actingAs($this->admin)
        ->post(route('admin.backups.store'), [
            'name' => 'manual_one',
            'backup_type' => 'database',
            'compression_type' => 'zip',
            'storage_config_id' => $this->storage->id,
            'retention_days' => 10,
            'scope_preset' => 'custom',
            'scope_database' => true,
            'scope_disks' => [],
            'scope_file_paths_text' => '',
            'scope_config_enabled' => false,
            'scope_config_files' => [],
            'scope_include_env' => false,
        ])
        ->assertRedirect();

    $backup = Backup::where('name', 'manual_one')->firstOrFail();
    expect($backup->status)->toBe('pending')
        ->and($backup->scope['database'])->toBeTrue();
    Queue::assertPushed(CreateBackupJob::class);
});

it('validates the create backup form', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.backups.create'))
        ->post(route('admin.backups.store'), ['name' => ''])
        ->assertRedirect(route('admin.backups.create'))
        ->assertSessionHasErrors(['name', 'backup_type', 'storage_config_id', 'retention_days']);
});

it('shows backup details with logs', function () {
    $backup = makeBackup(['status' => 'running']);
    BackupLog::create(['backup_id' => $backup->id, 'level' => 'info', 'message' => 'بدء النسخ']);

    $this->actingAs($this->admin)
        ->get(route('admin.backups.show', $backup))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Backups/Show')
            ->where('backup.id', $backup->id)
            ->where('backup.status', 'running')
            ->where('backup.storage_label', 'Local Disk (Local Storage)')
            ->where('backup.file_size', '2 KB')
            ->has('logs', 1)
            ->where('logs.0.level_label', 'معلومات'));

    $this->actingAs($this->admin)
        ->getJson(route('admin.backups.status', $backup))
        ->assertOk()
        ->assertJsonPath('status', 'running')
        ->assertJsonPath('logs.0.message', 'بدء النسخ');
});

it('deletes a backup through the service', function () {
    $backup = makeBackup();
    $this->mock(BackupService::class, fn ($mock) => $mock->shouldReceive('deleteBackup')->once()->andReturnTrue());

    $this->actingAs($this->admin)
        ->delete(route('admin.backups.destroy', $backup))
        ->assertRedirect(route('admin.backups.index'))
        ->assertSessionHas('success');
});

it('lists backup schedules', function () {
    makeSchedule();

    $this->actingAs($this->admin)
        ->get(route('admin.backup-schedules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackupSchedules/Index')
            ->has('schedules.data', 1)
            ->where('schedules.data.0.frequency_label', 'يومي')
            ->where('stats.total', 1)
            ->where('stats.active', 1));
});

it('renders the schedule create and edit forms', function () {
    $schedule = makeSchedule([
        'frequency' => 'weekly',
        'days_of_week' => [1, 3],
        'scope' => ['database' => true, 'files' => ['paths' => [], 'include_storage_disks' => []], 'config' => ['enabled' => false, 'files' => [], 'include_env' => false]],
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.backup-schedules.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackupSchedules/Form')
            ->missing('schedule')
            ->has('frequencies', 4)
            ->where('scopeForm.initial.scope_preset', 'standard'));

    $this->actingAs($this->admin)
        ->get(route('admin.backup-schedules.edit', $schedule))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackupSchedules/Form')
            ->where('schedule.id', $schedule->id)
            ->where('schedule.time', '02:00')
            ->where('schedule.days_of_week', [1, 3])
            ->where('schedule.storage_config_id', $this->storage->id)
            ->where('scopeForm.initial.scope_preset', 'custom')
            ->where('scopeForm.initial.scope_config_enabled', false));
});

it('creates, updates, toggles and deletes a schedule', function () {
    $payload = [
        'name' => 'Weekly Full',
        'backup_type' => 'full',
        'frequency' => 'weekly',
        'time' => '03:30',
        'days_of_week' => [0, 5],
        'day_of_month' => 1,
        'storage_config_id' => $this->storage->id,
        'compression_types' => ['zip'],
        'retention_days' => 14,
        'scope_preset' => 'standard',
        'scope_database' => true,
        'scope_disks' => ['public'],
        'scope_file_paths_text' => "storage/app/public\n",
        'scope_config_enabled' => true,
        'scope_config_files' => ['config/app.php'],
        'scope_include_env' => false,
    ];

    $this->actingAs($this->admin)
        ->post(route('admin.backup-schedules.store'), $payload)
        ->assertRedirect(route('admin.backup-schedules.index'));

    $schedule = BackupSchedule::where('name', 'Weekly Full')->firstOrFail();
    expect($schedule->days_of_week)->toEqual([0, 5])
        ->and($schedule->storage_drivers)->toBe(['local']);

    $this->actingAs($this->admin)
        ->put(route('admin.backup-schedules.update', $schedule), [...$payload, 'name' => 'Renamed', 'frequency' => 'daily'])
        ->assertRedirect(route('admin.backup-schedules.index'));
    expect($schedule->fresh()->name)->toBe('Renamed');

    $this->actingAs($this->admin)
        ->from(route('admin.backup-schedules.index'))
        ->post(route('admin.backup-schedules.toggle-active', $schedule))
        ->assertRedirect(route('admin.backup-schedules.index'));
    expect($schedule->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('admin.backup-schedules.destroy', $schedule))
        ->assertRedirect(route('admin.backup-schedules.index'));
    expect(BackupSchedule::find($schedule->id))->toBeNull();
});

it('validates the schedule form', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.backup-schedules.create'))
        ->post(route('admin.backup-schedules.store'), ['time' => '25:99', 'compression_types' => []])
        ->assertRedirect(route('admin.backup-schedules.create'))
        ->assertSessionHasErrors(['name', 'time', 'storage_config_id', 'compression_types']);
});

it('executes a schedule and redirects to the new backup', function () {
    Queue::fake();
    $schedule = makeSchedule();

    $response = $this->actingAs($this->admin)
        ->post(route('admin.backup-schedules.execute', $schedule));

    $backup = Backup::where('schedule_id', $schedule->id)->firstOrFail();
    $response->assertRedirect(route('admin.backups.show', $backup));
    Queue::assertPushed(CreateBackupJob::class);
});

it('renders and updates backup settings', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.settings.backup.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Backup/Index')
            ->where('settings.use_queue', true)
            ->where('settings.job_timeout', 600));

    $this->actingAs($this->admin)
        ->put(route('admin.settings.backup.update'), [
            'use_queue' => false,
            'sync_in_local' => true,
            'job_timeout' => 900,
            'default_retention_days' => 15,
            'prefer_mysqldump' => false,
            'notifications_enabled' => true,
            'notify_email' => 'ops@example.com',
            'webhook_url' => '',
        ])
        ->assertRedirect(route('admin.settings.backup.index'))
        ->assertSessionHas('success');

    $settings = app(\App\Services\BackupSettingsService::class)->getSettings();
    expect($settings['use_queue'])->toBeFalse()
        ->and($settings['sync_in_local'])->toBeTrue()
        ->and($settings['job_timeout'])->toBe(900)
        ->and($settings['notify_email'])->toBe('ops@example.com');
});

it('validates backup settings', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.settings.backup.index'))
        ->put(route('admin.settings.backup.update'), ['job_timeout' => 5, 'default_retention_days' => 0, 'notify_email' => 'nope'])
        ->assertRedirect(route('admin.settings.backup.index'))
        ->assertSessionHasErrors(['job_timeout', 'default_retention_days', 'notify_email']);
});

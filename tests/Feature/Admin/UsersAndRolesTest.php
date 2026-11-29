<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();

    $permissions = collect(['user-list', 'user-create', 'user-edit', 'user-delete', 'user-show', 'role-list', 'role-create', 'role-edit', 'role-delete'])
        ->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo($permissions);
});

it('lists users with filters as an Inertia page', function () {
    User::factory()->create(['name' => 'Findable Person']);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['query' => 'Findable']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Findable Person')
            ->where('filters.query', 'Findable')
            ->has('stats'));
});

it('creates a user with roles', function () {
    Role::create(['name' => 'editor']);

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'status' => 'active',
            'is_active' => '1',
            'roles' => ['editor'],
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->is_active)->toBeTrue()
        ->and($user->hasRole('editor'))->toBeTrue();
});

it('updates a user without changing the password and can clear roles', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'editor']));
    $hash = $user->password;

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Renamed',
            'email' => $user->email,
            'status' => 'inactive',
            'is_active' => '0',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->name)->toBe('Renamed')
        ->and($user->is_active)->toBeFalse()
        ->and($user->password)->toBe($hash)
        ->and($user->roles)->toBeEmpty();
});

it('toggles a user but not yourself', function () {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin)->post(route('admin.users.toggle-status', $user))->assertSessionHas('success');
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.users.toggle-status', $this->admin))->assertSessionHas('error');
    expect($this->admin->fresh()->is_active)->toBeTrue();
});

it('deletes another user but never yourself', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user))->assertSessionHas('success');
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');

    expect(User::find($user->id))->toBeNull()
        ->and(User::find($this->admin->id))->not->toBeNull();
});

it('renders user show and edit pages', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.users.show', $user))
        ->assertInertia(fn (Assert $page) => $page->component('Users/Show')->where('user.id', $user->id));

    $this->actingAs($this->admin)->get(route('admin.users.edit', $user))
        ->assertInertia(fn (Assert $page) => $page->component('Users/Form')->where('user.email', $user->email)->has('roles'));
});

it('forbids users without the permission', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
});

it('creates, updates and deletes a role with permissions', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'moderator', 'permissions' => ['user-list', 'user-show']])
        ->assertRedirect(route('admin.roles.index'));

    $role = Role::findByName('moderator');
    expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(['user-list', 'user-show']);

    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $role), ['name' => 'moderators', 'permissions' => []])
        ->assertRedirect(route('admin.roles.index'));
    expect($role->fresh()->name)->toBe('moderators')
        ->and($role->fresh()->permissions)->toBeEmpty();

    $this->actingAs($this->admin)->delete(route('admin.roles.destroy', $role))->assertSessionHas('success');
    expect(Role::find($role->id))->toBeNull();
});

it('renders the roles index and form pages', function () {
    $this->actingAs($this->admin)->get(route('admin.roles.index'))
        ->assertInertia(fn (Assert $page) => $page->component('Roles/Index')->has('roles.data')->has('stats'));

    $this->actingAs($this->admin)->get(route('admin.roles.create'))
        ->assertInertia(fn (Assert $page) => $page->component('Roles/Form')->has('groups'));
});

it('renders the dashboard with shared auth props', function () {
    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.id', $this->admin->id)
            ->has('auth.permissions')
            ->has('stats'));
});

<?php

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\ProductionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function setDemoLogin(bool $enabled, string $environment = 'testing'): void
{
    config(['app.demo_login' => ['enabled' => $enabled, 'email' => 'demo@chatbot.test', 'password' => 'demo-secret']]);
    app()->detectEnvironment(fn () => $environment);
}

test('login page gets no demo credentials when the flag is off', function () {
    setDemoLogin(false);

    $this->get('/login')->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Login')
        ->where('demo', null)
        ->where('devLogin', false));
});

test('login page gets the demo credentials when enabled outside production', function () {
    setDemoLogin(true);

    $this->get('/login')->assertInertia(fn (Assert $page) => $page
        ->where('demo.email', 'demo@chatbot.test')
        ->where('demo.password', 'demo-secret'));
});

test('production pre-fills the demo credentials while the flag is on', function () {
    setDemoLogin(true, 'production');
    $this->get('/login')->assertInertia(fn (Assert $page) => $page
        ->where('demo.email', 'demo@chatbot.test')
        ->where('demo.password', 'demo-secret'));

    setDemoLogin(false, 'production');
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', null));
});

test('nothing is pre-filled or created without a password', function () {
    setDemoLogin(true, 'production');
    config(['app.demo_login.password' => '']);

    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', null));
    (new DemoUserSeeder)->run();
    expect(User::where('email', 'demo@chatbot.test')->exists())->toBeFalse();
});

test('turning it off in production deactivates the demo account, and on again restores it', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);
    $active = fn () => (bool) User::where('email', 'demo@chatbot.test')->value('is_active');
    expect($active())->toBeTrue();

    setDemoLogin(false, 'production');
    (new DemoUserSeeder)->run();
    expect($active())->toBeFalse();

    setDemoLogin(true, 'production');
    (new DemoUserSeeder)->run();
    expect($active())->toBeTrue();
});

test('seeded demo account can sign in as an admin', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);

    $this->post('/login', ['email' => 'demo@chatbot.test', 'password' => 'demo-secret'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    expect(auth()->user()->hasRole('admin'))->toBeTrue();
});

test('demo seeder leaves an existing account with the same email alone', function () {
    setDemoLogin(true);
    $user = User::factory()->create(['email' => 'demo@chatbot.test']);

    $this->seed(DemoUserSeeder::class);

    expect($user->fresh()->password)->toBe($user->password)
        ->and($user->fresh()->roles)->toBeEmpty();
});

test('the quick login button signs in to the demo account without a password', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);

    $this->post('/demo-login')->assertRedirect(route('dashboard', absolute: false));

    expect(auth()->user()->email)->toBe('demo@chatbot.test');
});

test('the quick login is closed while the flag is off, and never opens a real account', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);
    setDemoLogin(false);
    $this->post('/demo-login')->assertNotFound();

    User::where('email', 'demo@chatbot.test')->update(['name' => 'A real person']);
    setDemoLogin(true);
    $this->post('/demo-login')->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('a demo password that no longer matches the login page is repaired on deploy', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);
    User::where('email', 'demo@chatbot.test')->first()->update(['password' => 'changed']);

    $this->seed(DemoUserSeeder::class);

    $this->post('/login', ['email' => 'demo@chatbot.test', 'password' => 'demo-secret']);
    $this->assertAuthenticated();
});

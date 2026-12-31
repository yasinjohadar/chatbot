<?php

use App\Models\User;
use App\Support\DemoLogin;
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

const DEMO_KEY = 'k3y-that-is-long-enough-for-prod';
const DEMO_PASSWORD = 'passw0rd-long-enough-for-prod';

function setProductionDemo(?string $key = DEMO_KEY, string $password = DEMO_PASSWORD, bool $enabled = true): void
{
    setDemoLogin($enabled, 'production');
    config(['app.demo_login.key' => $key, 'app.demo_login.password' => $password]);
}

test('production shows the demo credentials only to the secret link', function () {
    setProductionDemo();

    foreach (['/login', '/login?demo=', '/login?demo=wrong', '/login?demo[]='.DEMO_KEY] as $url) {
        $this->get($url)
            ->assertInertia(fn (Assert $page) => $page->where('demo', null))
            ->assertDontSee(DEMO_PASSWORD);
    }

    $this->get('/login?demo='.DEMO_KEY)
        ->assertInertia(fn (Assert $page) => $page->where('demo.password', DEMO_PASSWORD));
});

test('production stays off without a strong key and its own password', function (?string $key, string $password) {
    setProductionDemo($key, $password);

    $this->get('/login?demo='.$key)->assertInertia(fn (Assert $page) => $page->where('demo', null));

    (new DemoUserSeeder)->run();
    expect(User::where('email', 'demo@chatbot.test')->exists())->toBeFalse();
})->with([
    'no key' => [null, DEMO_PASSWORD],
    'empty key' => ['', DEMO_PASSWORD],
    'short key' => ['short', DEMO_PASSWORD],
    'empty password' => [DEMO_KEY, ''],
    'public password' => [DEMO_KEY, DemoLogin::PUBLIC_PASSWORD],
]);

test('turning it off in production deactivates the demo account, and on again restores it', function () {
    setDemoLogin(true);
    $this->seed(ProductionSeeder::class);
    $active = fn () => (bool) User::where('email', 'demo@chatbot.test')->value('is_active');
    expect($active())->toBeTrue();

    setProductionDemo(enabled: false);
    (new DemoUserSeeder)->run();
    expect($active())->toBeFalse();

    setProductionDemo();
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

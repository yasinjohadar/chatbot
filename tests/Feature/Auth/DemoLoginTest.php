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

test('production never exposes or creates the demo account, even with the flag on', function () {
    setDemoLogin(true, 'production');

    $this->get('/login')
        ->assertInertia(fn (Assert $page) => $page->where('demo', null))
        ->assertDontSee('demo-secret');

    (new DemoUserSeeder)->run();
    expect(User::where('email', 'demo@chatbot.test')->exists())->toBeFalse();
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

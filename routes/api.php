<?php

use App\Http\Controllers\Api\EvolutionWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the RouteServiceProvider and are assigned
| to the "api" middleware group, which is stateless and does not apply
| CSRF protection — required for external webhook callbacks.
|
*/

Route::post('/webhooks/evolution/{instance?}', [EvolutionWebhookController::class, 'handle'])
    ->name('api.webhooks.evolution');

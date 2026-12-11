<?php

use Illuminate\Support\Facades\Route;
use Prawnwire\Laravel\Http\Controllers\WebhookController;
use Prawnwire\Laravel\Http\Middleware\VerifyWebhookSignature;

$path = config('prawnwire.webhook.path');
$middleware = config('prawnwire.webhook.middleware');

Route::post(is_string($path) && $path !== '' ? $path : 'prawnwire/webhook', WebhookController::class)
    ->middleware([...(is_array($middleware) ? $middleware : []), VerifyWebhookSignature::class])
    ->name('prawnwire.webhook');

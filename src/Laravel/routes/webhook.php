<?php

declare(strict_types=1);

use Andmarruda\InstagramLaravel\Laravel\Webhooks\WebhookController;
use Illuminate\Support\Facades\Route;

$path = trim((string) config('instagram.webhook.path', 'instagram/webhook'), '/');

// No "web" middleware on purpose: Meta can't send a CSRF token.
Route::get($path, [WebhookController::class, 'verify'])->name('instagram.webhook.verify');
Route::post($path, [WebhookController::class, 'handle'])->name('instagram.webhook.handle');

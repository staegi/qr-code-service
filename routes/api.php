<?php

declare(strict_types=1);

use App\Actions\ShowQrCodeAction;
use Illuminate\Support\Facades\Route;

/* ── Any frontend or service with a Keycloak token of the realm ──────────── */

Route::middleware(['auth:api', 'throttle:qr-codes'])->group(function () {
    Route::get('/qr-codes', ShowQrCodeAction::class);
});

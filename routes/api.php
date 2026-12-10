<?php

declare(strict_types=1);

use App\Actions\ListLabelFormatsAction;
use App\Actions\PrintLabelsAction;
use App\Actions\ShowQrCodeAction;
use Illuminate\Support\Facades\Route;

/* ── Any frontend or service with a Keycloak token of the realm ──────────── */

// One call counts once against the limit, also a call with 500 labels.
Route::middleware(['auth:api', 'throttle:qr-codes'])->group(function () {
    Route::get('/qr-codes', ShowQrCodeAction::class);
    Route::get('/label-formats', ListLabelFormatsAction::class);
    Route::post('/labels', PrintLabelsAction::class);
});

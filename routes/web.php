<?php

use App\Http\Controllers\DocsController;
use Illuminate\Support\Facades\Route;

/*
 * Kairi is an API-only application — every route it serves to clients lives in
 * routes/api.php. The only HTML surface is the documentation: Scramble
 * registers /docs and /openapi.json from AppServiceProvider, and the guide
 * below sits in front of them.
 */

Route::get('/docs/endpoints', [DocsController::class, 'endpoints']);

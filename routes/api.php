<?php

use App\Http\Controllers\ApiController as Api;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/projects/{project}/surveys')->middleware('throttle:api')->group(function () {
    Route::get('/', [Api::class, 'index']);
    Route::prefix('{survey}')->whereNumber('survey')->group(function () {
        Route::get('/', [Api::class, 'show']);
        Route::get('/results', [Api::class, 'results']);
        Route::get('/responses', [Api::class, 'responses']);
        Route::get('/invitations', [Api::class, 'invitations']);
        Route::post('/invitations', [Api::class, 'invite']);
    });
});

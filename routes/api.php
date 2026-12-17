<?php

use App\Http\Controllers\ApiController as Api;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/projects/{project}')->middleware('throttle:api')->group(function () {
    Route::get('/feedback', [Api::class, 'index']);
    Route::post('/feedback', [Api::class, 'store']);
    Route::get('/feedback/{number}', [Api::class, 'show'])->whereNumber('number');
    Route::post('/feedback/{number}/comments', [Api::class, 'comment'])->whereNumber('number');
    Route::post('/feedback/{number}/vote', [Api::class, 'vote'])->whereNumber('number');
    Route::get('/roadmap', [Api::class, 'roadmap']);
    Route::get('/changelog', [Api::class, 'changelog']);
    Route::get('/meta', [Api::class, 'meta']);
    Route::get('/surveys', [Api::class, 'surveys']);
    Route::post('/surveys/{survey}/invitations', [Api::class, 'invite'])->whereNumber('survey');
});

// Ohne Token, nur für öffentliche Projekte; CORS gemäss Domain-Liste.
Route::prefix('public/{project}')->middleware('throttle:api')->group(function () {
    Route::get('/{resource}', [Api::class, 'open'])->whereIn('resource', ['feedback', 'roadmap', 'changelog']);
});

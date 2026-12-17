<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;

/** Zugang zum Verwaltungsbereich eines Projekts. */
class ProjectAccess
{
    public function handle(Request $request, Closure $next)
    {
        // 404 statt 403, damit fremde Projekte nicht erkennbar sind.
        abort_unless(Access::manages($request->user(), $request->route('project')), 404);

        return $next($request);
    }
}

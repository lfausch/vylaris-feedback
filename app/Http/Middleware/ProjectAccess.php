<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;

/** project:view für das Portal, project:manage für die Verwaltung. */
class ProjectAccess
{
    public function handle(Request $request, Closure $next, string $level = 'view')
    {
        $project = $request->route('project');
        $user = $request->user();
        if ($level === 'manage') {
            // 404 statt 403, damit fremde Projekte nicht erkennbar sind.
            abort_unless(Access::manages($user, $project), 404);
        } elseif (! Access::view($user, $project)) {
            if (! $user && $project->isPublic()) {
                return redirect()->guest(route('login'));
            }
            abort(404);
        }

        return $next($request);
    }
}

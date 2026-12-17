<?php

namespace App\Http\Middleware;

use App\Services\Surveys;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Closure;
use Illuminate\Http\Request;
use Throwable;

/** Sprache, gesperrte Konten und Sicherheits-Header. */
class Prepare
{
    public const LOCALES = ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'it' => 'Italiano'];

    public function handle(Request $request, Closure $next)
    {
        Settings::flush();
        $user = $request->user();
        if ($user?->blocked_at) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }
        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(10)))) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }
        $project = $request->route('project');
        $locale = $user?->locale
            ?? ($request->hasSession() ? $request->session()->get('locale') : null)
            ?? ($request->query('lang'))
            ?? (is_object($project) ? $project->locale : null)
            ?? Settings::get('app.default_locale');
        app()->setLocale(array_key_exists((string) $locale, self::LOCALES) ? $locale : 'de');

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        // Alpine.js benötigt 'unsafe-eval'; Inline-Skripte bleiben verboten.
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self'; connect-src 'self'; base-uri 'self'; form-action 'self' https:; object-src 'none'; frame-ancestors 'none'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    /** Läuft der Cronjob nicht, werden fällige Einladungen nach Seitenaufrufen verschickt. */
    public function terminate(Request $request, $response): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        try {
            $last = Cache::get('cron.last');
            if ((! $last || Carbon::parse($last)->lt(now()->subMinutes(3))) && Cache::add('mail.fallback', 1, 60)) {
                Surveys::sendDue(10);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}

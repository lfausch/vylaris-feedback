<?php

namespace App\Providers;

use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');
        Gate::define('superadmin', fn ($user) => $user->is_superadmin);
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        // Links in E-Mails und Webhooks stammen immer aus APP_URL, nicht aus dem Host-Header.
        if (! $this->app->runningUnitTests() && config('app.url') && is_file(storage_path('installed.lock'))) {
            URL::forceRootUrl(config('app.url'));
        }
        $this->mail();
        Event::listen(JobProcessing::class, function () {
            Settings::flush();
            $this->mail();
        });

        $by = fn (Request $r) => $r->user()?->id ?: $r->ip();
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute(5)->by($r->ip()), Limit::perHour(20)->by('mail:'.strtolower((string) $r->input('email')))]);
        RateLimiter::for('write', fn (Request $r) => [Limit::perMinute(10)->by('w:'.$by($r)), Limit::perHour(120)->by('wh:'.$by($r))]);
        RateLimiter::for('vote', fn (Request $r) => [Limit::perMinute(20)->by('v:'.$by($r)), Limit::perDay(300)->by('vd:'.$by($r))]);
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->bearerToken() ? hash('sha256', $r->bearerToken()) : $r->ip()));
    }

    private function mail(): void
    {
        if (! Settings::get('mail.host')) {
            return;
        }
        $encryption = Settings::get('mail.encryption', 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => Settings::get('mail.host'),
            'mail.mailers.smtp.port' => (int) Settings::get('mail.port', 587),
            'mail.mailers.smtp.username' => Settings::get('mail.username'),
            'mail.mailers.smtp.password' => Settings::get('mail.password'),
            'mail.from.address' => Settings::get('mail.from', 'feedback@localhost'),
            'mail.from.name' => Settings::get('app.name'),
        ]);
        if ($this->app->resolved('mail.manager')) {
            $this->app->make('mail.manager')->forgetMailers();
        }
    }
}

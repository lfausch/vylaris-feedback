<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;

/** Für Hoster ohne Befehls-Cron: führt den Scheduler per URL aus. */
class CronController extends Controller
{
    public function __invoke(string $token)
    {
        $expected = (string) Settings::get('cron.token');
        abort_unless($expected !== '' && hash_equals($expected, $token), 404);
        ignore_user_abort(true);
        @set_time_limit(120);
        Artisan::call('vf:tick');
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 45, '--tries' => 3]);
        if (\Illuminate\Support\Facades\Cache::add('cron.pruned', 1, 86400)) {
            Artisan::call('vf:prune');
        }

        return response('OK', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}

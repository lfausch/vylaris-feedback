<?php

use App\Services\Maintenance;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('vf:tick', fn () => Maintenance::tick())->purpose('Geplante Veröffentlichungen und Webhook-Wiederholungen');
Artisan::command('vf:prune', fn () => Maintenance::prune())->purpose('Aufbewahrungsfristen anwenden');

Schedule::command('vf:tick')->everyMinute()->withoutOverlapping(10);
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(10);
Schedule::command('vf:prune')->dailyAt('03:17');

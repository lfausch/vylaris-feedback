<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginToken;
use App\Models\WebhookDelivery;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;

class Maintenance
{
    public static function tick(): void
    {
        Cache::put('cron.last', now()->toIso8601String(), 86400 * 30);
        Surveys::sendDue();
        foreach (WebhookDelivery::where('status', 'pending')->where('next_attempt_at', '<=', now()->subSeconds(30))->with('webhook')->limit(20)->get() as $delivery) {
            Webhooks::deliver($delivery);
        }
    }

    public static function prune(): void
    {
        LoginToken::where('expires_at', '<', now())->delete();
        foreach ([['retention.audit_days', fn ($d) => AuditLog::where('created_at', '<', $d)->delete()],
            ['retention.delivery_days', fn ($d) => WebhookDelivery::where('created_at', '<', $d)->delete()]] as [$key, $delete]) {
            if (($days = (int) Settings::get($key)) > 0) {
                $delete(now()->subDays($days));
            }
        }
    }
}

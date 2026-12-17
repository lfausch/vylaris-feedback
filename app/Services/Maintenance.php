<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ChangelogEntry;
use App\Models\LoginToken;
use App\Models\WebhookDelivery;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Maintenance
{
    public static function tick(): void
    {
        Cache::put('cron.last', now()->toIso8601String(), 86400 * 30);
        foreach (ChangelogEntry::live()->whereNull('announced_at')->with('project')->limit(20)->get() as $entry) {
            self::announce($entry);
        }
        foreach (WebhookDelivery::where('status', 'pending')->where('next_attempt_at', '<=', now()->subSeconds(30))->with('webhook')->limit(20)->get() as $delivery) {
            Webhooks::deliver($delivery);
        }
    }

    public static function announce(ChangelogEntry $entry): void
    {
        $claimed = ChangelogEntry::whereKey($entry->id)->whereNull('announced_at')->update(['announced_at' => now(), 'status' => 'published']);
        if ($claimed) {
            $entry->refresh();
            Notifier::changelogPublished($entry);
            Webhooks::dispatch($entry->project, 'changelog.published', Webhooks::changelog($entry));
        }
    }

    public static function prune(): void
    {
        LoginToken::where('expires_at', '<', now())->delete();
        foreach ([['retention.audit_days', fn ($d) => AuditLog::where('created_at', '<', $d)->delete()],
            ['retention.delivery_days', fn ($d) => WebhookDelivery::where('created_at', '<', $d)->delete()],
            ['retention.notification_days', fn ($d) => DB::table('notifications')->where('created_at', '<', $d)->delete()]] as [$key, $delete]) {
            if (($days = (int) Settings::get($key)) > 0) {
                $delete(now()->subDays($days));
            }
        }
    }
}

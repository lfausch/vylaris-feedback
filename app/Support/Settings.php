<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

class Settings
{
    private const SECRET = ['mail.password', 'oidc.client_secret', 'updates.token'];

    public const DEFAULTS = [
        'app.name' => 'VylarisFeedback',
        'app.accent' => '#6366f1',
        'app.logo' => null,
        'app.default_locale' => 'de',
        'app.imprint_url' => null,
        'app.privacy_url' => null,
        'app.show_vylaris_branding' => '1',
        'app.registration' => '1',
        'upload.extensions' => 'png,jpg,jpeg,gif,webp,pdf,txt,log,zip',
        'upload.max_kb' => '5120',
        'mail.intro' => null,
        'mail.footer' => null,
        'retention.audit_days' => '365',
        'retention.delivery_days' => '30',
        'retention.notification_days' => '180',
        'updates.channel' => 'stable',
        'webhooks.allow_private' => '0',
    ];

    private static ?array $cache = null;

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$cache === null) {
            try {
                self::$cache = DB::table('settings')->pluck('value', 'key')->all();
            } catch (Throwable) {
                return self::DEFAULTS[$key] ?? $default;
            }
        }
        $value = self::$cache[$key] ?? null;
        if ($value === null) {
            return self::DEFAULTS[$key] ?? $default;
        }
        if (in_array($key, self::SECRET, true)) {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return $default;
            }
        }

        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        if ($value === null || $value === '') {
            DB::table('settings')->where('key', $key)->delete();
        } else {
            $value = (string) $value;
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => in_array($key, self::SECRET, true) ? Crypt::encryptString($value) : $value]);
        }
        self::flush();
    }
}

<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\User;
use App\Services\Projects;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use PDO;

/** Logik hinter public/setup.php. Die Prüfungen laufen ohne Framework. */
class Installer
{
    public const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'intl', 'mbstring', 'openssl', 'pdo', 'session', 'tokenizer', 'xml', 'zip'];

    /** @return array<string,bool> */
    public static function requirements(string $root): array
    {
        $checks = ['PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>=')];
        foreach (self::EXTENSIONS as $extension) {
            $checks[$extension] = extension_loaded($extension);
        }
        $checks['pdo_mysql / pdo_sqlite'] = extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite');
        foreach (['storage', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $checks[$dir] = is_dir("$root/$dir") && is_writable("$root/$dir");
        }
        $checks['.env'] = is_file("$root/.env") ? is_writable("$root/.env") : is_writable($root);
        $checks['public/build'] = is_file("$root/public/build/manifest.json");

        return $checks;
    }

    public static function locked(string $root): bool
    {
        return is_file("$root/storage/installed.lock");
    }

    public static function testDatabase(array $db): void
    {
        new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4", $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    }

    private static function quote(string $value): string
    {
        return '"'.addcslashes(str_replace(["\r", "\n"], '', $value), '"\\$').'"';
    }

    public static function env(array $db, string $url, string $key): string
    {
        $values = [
            'APP_NAME' => 'VylarisFeedback', 'APP_ENV' => 'production', 'APP_KEY' => $key, 'APP_DEBUG' => 'false', 'APP_URL' => rtrim($url, '/'),
            'APP_LOCALE' => 'de', 'APP_FALLBACK_LOCALE' => 'de',
            'LOG_CHANNEL' => 'daily', 'LOG_LEVEL' => 'warning', 'LOG_DAILY_DAYS' => '14',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['host'], 'DB_PORT' => (string) $db['port'], 'DB_DATABASE' => $db['database'], 'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password'],
            'SESSION_DRIVER' => 'database', 'SESSION_LIFETIME' => '43200', 'SESSION_ENCRYPT' => 'true', 'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false',
            'CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'database', 'MAIL_MAILER' => 'sendmail', 'MAIL_FROM_ADDRESS' => 'feedback@'.(parse_url($url, PHP_URL_HOST) ?: 'localhost'), 'MAIL_FROM_NAME' => 'VylarisFeedback',
        ];

        return implode("\n", array_map(fn ($k, $v) => $k.'='.self::quote($v), array_keys($values), $values))."\n";
    }

    /** Datenbank aufbauen und erste Daten anlegen (Framework muss gestartet sein). */
    public static function install(array $data, string $root): User
    {
        Artisan::call('migrate', ['--force' => true]);
        Settings::flush();
        $user = User::firstOrNew(['email' => strtolower($data['email'])]);
        $user->fill(['name' => $data['name'], 'password' => $data['password'], 'locale' => $data['locale']]);
        $user->forceFill(['is_superadmin' => true, 'email_verified_at' => now()])->save();
        Settings::set('app.name', $data['app_name']);
        Settings::set('app.default_locale', $data['locale']);
        Settings::set('cron.token', Str::random(40));
        app()->setLocale($data['locale']);
        $org = Organization::firstOrCreate(['slug' => Str::slug($data['organization']) ?: 'organisation'], ['name' => $data['organization']]);
        $org->members()->firstOrCreate(['user_id' => $user->id], ['role' => 'admin']);
        if (! empty($data['project']) && ! $org->projects()->exists()) {
            Projects::create($org, ['name' => $data['project'], 'slug' => Str::slug($data['project']) ?: 'projekt', 'locale' => $data['locale']]);
        }
        file_put_contents("$root/storage/installed.lock", date('c')."\n");

        return $user;
    }
}

<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
use ZipArchive;

class Updater
{
    /** Bewusst fest eingebaut und nicht konfigurierbar. */
    public const REPOSITORY = 'lfausch/vylaris-feedback';

    /** Pfade, die ein Update nie überschreibt. */
    private const PROTECTED = ['.env', 'storage/', 'public/storage'];

    public static function current(): string
    {
        return trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0';
    }

    private static function client()
    {
        $http = Http::withHeaders(['User-Agent' => 'VylarisFeedback-Updater'])->timeout(120);

        return ($token = Settings::get('updates.token')) ? $http->withToken($token) : $http;
    }

    /** Neuestes passendes Release oder null, wenn die Installation aktuell ist. */
    public static function latest(): ?array
    {
        $beta = Settings::get('updates.channel') === 'beta';
        $releases = self::client()->get('https://api.github.com/repos/'.self::REPOSITORY.'/releases', ['per_page' => 30])->throw()->json();
        $best = null;
        foreach ($releases as $release) {
            $version = ltrim($release['tag_name'] ?? '', 'v');
            if (! empty($release['draft']) || (! $beta && ! empty($release['prerelease'])) || ! preg_match('/^\d+\.\d+\.\d+(-beta\.\d+)?$/', $version)) {
                continue;
            }
            $asset = collect($release['assets'] ?? [])->first(fn ($a) => ($a['name'] ?? '') === "vylaris-feedback-{$version}.zip");
            if ($asset && version_compare($version, self::current(), '>') && (! $best || version_compare($version, $best['version'], '>'))) {
                $best = ['version' => $version, 'url' => $asset['url'], 'notes' => (string) ($release['body'] ?? '')];
            }
        }

        return $best;
    }

    public static function install(array $release): void
    {
        @set_time_limit(600);
        ignore_user_abort(true);
        $work = storage_path('app/updates');
        File::ensureDirectoryExists($work);
        $zip = $work.'/'.$release['version'].'.zip';
        self::client()->withHeaders(['Accept' => 'application/octet-stream'])->sink($zip)->get($release['url'])->throw();
        try {
            self::apply($zip, base_path(), storage_path('app/backups/'.date('Ymd-His')), function () {
                self::dumpDatabase(storage_path('app/backups/database-'.date('Ymd-His').'.sql'));
                Artisan::call('migrate', ['--force' => true]);
            });
        } finally {
            @unlink($zip);
        }
    }

    /** Spielt ein Archiv ein und stellt bei einem Fehler die vorherigen Dateien wieder her. */
    public static function apply(string $zipPath, string $target, string $backup, ?callable $after = null): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Invalid archive');
        }
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, '/') || str_contains($name, '\\') || in_array('..', explode('/', $name), true)) {
                throw new RuntimeException('Unsafe path in archive');
            }
            if (str_ends_with($name, '/') || collect(self::PROTECTED)->contains(fn ($p) => $name === rtrim($p, '/') || str_starts_with($name, $p))) {
                continue;
            }
            $files[] = $name;
        }
        if (! in_array('VERSION', $files, true) || ! in_array('artisan', $files, true)) {
            throw new RuntimeException('Archive is not a VylarisFeedback release');
        }

        app()->maintenanceMode()->activate(['except' => [], 'status' => 503]);
        $created = [];
        $replaced = [];
        try {
            foreach ($files as $name) {
                $path = $target.'/'.$name;
                if (is_file($path)) {
                    File::ensureDirectoryExists(dirname($backup.'/'.$name));
                    if (! copy($path, $backup.'/'.$name)) {
                        throw new RuntimeException("Backup failed: {$name}");
                    }
                    $replaced[] = $name;
                } else {
                    $created[] = $name;
                }
                File::ensureDirectoryExists(dirname($path));
                if (file_put_contents($path, $zip->getFromName($name)) === false) {
                    throw new RuntimeException("Write failed: {$name}");
                }
            }
            foreach (glob($target.'/bootstrap/cache/*.php') ?: [] as $cached) {
                @unlink($cached);
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            if ($after) {
                $after();
            }
        } catch (Throwable $e) {
            foreach ($replaced as $name) {
                @copy($backup.'/'.$name, $target.'/'.$name);
            }
            foreach ($created as $name) {
                @unlink($target.'/'.$name);
            }
            throw $e;
        } finally {
            $zip->close();
            app()->maintenanceMode()->deactivate();
        }
    }

    public static function dumpDatabase(string $path): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        File::ensureDirectoryExists(dirname($path));
        $out = fopen($path, 'w');
        fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n");
        $pdo = DB::connection()->getPdo();
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            $table = array_values((array) $row)[0];
            $create = (array) DB::select("SHOW CREATE TABLE `{$table}`")[0];
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n".$create['Create Table'].";\n");
            foreach (DB::table($table)->cursor() as $record) {
                $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $record);
                fwrite($out, "INSERT INTO `{$table}` VALUES (".implode(',', $values).");\n");
            }
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
    }
}

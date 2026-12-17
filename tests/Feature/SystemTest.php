<?php

namespace Tests\Feature;

use App\Services\Updater;
use App\Support\Installer;
use App\Support\Settings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SystemTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/vf-'.uniqid();
        File::ensureDirectoryExists($this->tmp.'/storage');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    public function test_installer_creates_admin_and_locks(): void
    {
        $this->assertFalse(Installer::locked($this->tmp));
        $user = Installer::install(['email' => 'Admin@Example.test', 'name' => 'Admin', 'password' => 'sehr-geheim-123', 'app_name' => 'Test', 'locale' => 'de', 'organization' => 'Firma', 'project' => 'Produkt'], $this->tmp);
        $this->assertTrue($user->is_superadmin);
        $this->assertTrue(Installer::locked($this->tmp));
        $this->assertDatabaseHas('projects', ['slug' => 'produkt']);
        $this->assertNotEmpty(Settings::get('cron.token'));
    }

    public function test_env_values_cannot_inject_lines(): void
    {
        $env = Installer::env(['host' => 'h', 'port' => 3306, 'database' => 'd', 'username' => 'u', 'password' => "a\"b\nAPP_DEBUG=true\$x"], 'https://x.test', 'base64:k');
        $this->assertSame(1, preg_match_all('/^APP_DEBUG=/m', $env));
        $parsed = \Dotenv\Dotenv::parse($env);
        $this->assertSame('a"bAPP_DEBUG=true$x', $parsed['DB_PASSWORD']);
    }

    private function zip(array $files): string
    {
        $path = $this->tmp.'/u.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    public function test_update_keeps_env_and_rolls_back_on_failure(): void
    {
        $target = $this->tmp.'/app';
        File::ensureDirectoryExists($target);
        file_put_contents("$target/VERSION", '1.0.0');
        file_put_contents("$target/.env", 'KEEP');
        $zip = $this->zip(['VERSION' => '1.1.0', 'artisan' => 'a', '.env' => 'BAD', 'storage/x' => 'y']);
        try {
            Updater::apply($zip, $target, $this->tmp.'/backup', fn () => throw new RuntimeException('Migration fehlgeschlagen'));
            $this->fail();
        } catch (RuntimeException) {
        }
        $this->assertSame('1.0.0', file_get_contents("$target/VERSION"));
        $this->assertFileDoesNotExist("$target/artisan");
        Updater::apply($zip, $target, $this->tmp.'/backup2');
        $this->assertSame('1.1.0', file_get_contents("$target/VERSION"));
        $this->assertSame('KEEP', file_get_contents("$target/.env"));
        $this->assertFileDoesNotExist("$target/storage/x");
    }

    public function test_update_rejects_path_traversal(): void
    {
        $this->expectException(RuntimeException::class);
        Updater::apply($this->zip(['VERSION' => '1', 'artisan' => 'a', '../evil' => 'x']), $this->tmp.'/app', $this->tmp.'/b');
    }

    public function test_beta_channel_also_installs_stable_releases(): void
    {
        $release = fn (string $v, bool $pre) => ['tag_name' => "v$v", 'prerelease' => $pre, 'assets' => [['name' => "vylaris-feedback-$v.zip", 'url' => 'u']]];
        // Das Stable-Release ist neuer als die letzte Beta.
        Http::fake(['*' => Http::response([$release('9.0.0', false), $release('9.0.0-beta.2', true)])]);
        Settings::set('updates.channel', 'beta');
        $this->assertSame('9.0.0', Updater::latest()['version']);
    }

    public function test_update_channels(): void
    {
        $release = fn (string $v, bool $pre) => ['tag_name' => "v$v", 'prerelease' => $pre, 'assets' => [['name' => "vylaris-feedback-$v.zip", 'url' => 'u']]];
        Http::fake(['*' => Http::response([$release('9.1.0-beta.1', true), $release('9.0.0', false)])]);
        $this->assertSame('9.0.0', Updater::latest()['version']);
        Settings::set('updates.channel', 'beta');
        $this->assertSame('9.1.0-beta.1', Updater::latest()['version']);
    }
}

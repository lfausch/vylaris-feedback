<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class TranslationTest extends TestCase
{
    public function test_all_strings_are_translated(): void
    {
        $root = dirname(__DIR__, 2);
        $keys = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        foreach (['app', 'resources/views'] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS)) as $file) {
                preg_match_all('/(?<![\w>])(?:__|trans_choice)\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/u', file_get_contents($file), $m);
                foreach ($m[1] as $key) {
                    $keys[str_replace(["\\'", '\\\\'], ["'", '\\'], $key)] = true;
                }
            }
        }
        foreach (['en', 'fr', 'it'] as $locale) {
            $strings = json_decode(file_get_contents("$root/lang/$locale.json"), true);
            $this->assertSame([], array_values(array_diff(array_keys($keys), array_keys($strings))), "Fehlende Übersetzungen: $locale");
            foreach ($strings as $source => $translated) {
                preg_match_all('/:\w+/', $source, $a);
                foreach ($a[0] as $placeholder) {
                    $this->assertStringContainsString($placeholder, $translated, "$locale: $source");
                }
            }
        }
    }
}

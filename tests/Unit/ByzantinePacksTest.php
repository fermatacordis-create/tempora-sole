<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The three Byzantine packs come from one list of feasts: they must not drift from it. */
final class ByzantinePacksTest extends TestCase
{
    public function test_the_packs_are_up_to_date(): void
    {
        $root = dirname(__DIR__, 2);
        $before = [];
        foreach (glob("$root/packs/byzantine-*/pack.json") ?: [] as $file) {
            $before[$file] = file_get_contents($file);
        }
        $this->assertCount(3, $before);

        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/bin/build-byzantine-packs.php"), $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
        foreach ($before as $file => $content) {
            $this->assertSame($content, file_get_contents($file), "Run php bin/build-byzantine-packs.php: $file is out of date");
        }
    }
}

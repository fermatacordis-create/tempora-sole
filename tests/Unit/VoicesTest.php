<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The words the site says in someone else's voice: every quotation with its author and its source. */
final class VoicesTest extends TestCase
{
    private const MOMENTS = ['any', 'night', 'weekend', 'stay1', 'stay2', 'stay3', 'lost'];

    public function test_every_quotation_is_complete_and_every_moment_has_one(): void
    {
        $files = glob(dirname(__DIR__, 2) . '/data/voices/*.json') ?: [];
        $this->assertNotSame([], $files);

        foreach ($files as $file) {
            $voice = json_decode((string) file_get_contents($file), true);
            $this->assertSame(basename($file, '.json'), $voice['id']);
            $seen = array_fill_keys(self::MOMENTS, 0);
            $ids = [];
            foreach ($voice['lines'] as $line) {
                $this->assertArrayNotHasKey($line['id'], $ids, 'Repeated id');
                $ids[$line['id']] = true;
                foreach (['text', 'author', 'source'] as $key) {
                    foreach (['es', 'en'] as $lang) {
                        $value = $line[$key][$lang] ?? '';
                        $this->assertNotSame('', trim($value), "{$line['id']} $key $lang");
                        // aside.js replaces %s with the time or the minutes.
                        $this->assertStringNotContainsString('%', $value, $line['id']);
                    }
                }
                $this->assertNotSame([], $line['when'], $line['id']);
                foreach ($line['when'] as $when) {
                    $this->assertContains($when, self::MOMENTS, $line['id']);
                    $seen[$when]++;
                }
            }
            foreach ($seen as $when => $count) {
                $this->assertGreaterThan(0, $count, basename($file) . ": nothing for $when");
            }
        }
    }
}

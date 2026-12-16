<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionMessage;
use Tempora\Adapters\WordPress\SnowConsumer;

final class WordPressSnowConsumerTest extends TestCase
{
    private SnowConsumer $consumer;

    protected function setUp(): void
    {
        $this->consumer = new SnowConsumer();
    }

    public function test_accepts_persistent_snow(): void
    {
        $message = new ActionMessage('christmas', 'effect.snow', 'persistent', 0, []);

        $this->assertTrue($this->consumer->accepts($message));
    }

    public function test_ignores_micro_snow(): void
    {
        $message = new ActionMessage('christmas', 'effect.snow', 'micro', 0, []);

        $this->assertFalse($this->consumer->accepts($message));
    }

    public function test_ignores_rain(): void
    {
        $message = new ActionMessage('rain', 'effect.rain', 'persistent', 0, []);

        $this->assertFalse($this->consumer->accepts($message));
    }

    public function test_ignores_leaves(): void
    {
        $message = new ActionMessage('autumn', 'effect.leaves', 'persistent', 0, []);

        $this->assertFalse($this->consumer->accepts($message));
    }

    public function test_ignores_banner(): void
    {
        $message = new ActionMessage('promo', 'content.banner', 'persistent', 0, []);

        $this->assertFalse($this->consumer->accepts($message));
    }

    public function test_ignores_webhook(): void
    {
        $message = new ActionMessage('sync', 'automation.webhook', 'persistent', 0, []);

        $this->assertFalse($this->consumer->accepts($message));
    }
}

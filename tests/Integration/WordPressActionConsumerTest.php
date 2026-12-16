<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempora\Actions\ActionMessage;
use Tempora\Adapters\WordPress\ActionConsumer;

final class WordPressActionConsumerTest extends TestCase
{
    #[DataProvider('messages')]
    public function test_accepts(bool $expected, string $action, string $mode, int $duration): void
    {
        $consumer = new ActionConsumer();
        $message = new ActionMessage('e', $action, $mode, $duration, []);
        $consumer($message);

        $this->assertSame($expected, $consumer->accepts($message));
        $this->assertCount($expected ? 1 : 0, $consumer->messages(explode('.', $action)[0]));
    }

    public static function messages(): iterable
    {
        foreach (ActionConsumer::EFFECTS as $effect) {
            yield "$effect continuo" => [true, "effect.$effect", 'persistent', 0];
            yield "$effect breve" => [true, "effect.$effect", 'micro', 3000];
        }
        foreach (ActionConsumer::CONTENT as $content) {
            yield $content => [true, "content.$content", 'persistent', 0];
            yield "$content breve" => [false, "content.$content", 'micro', 3000];
        }
        yield 'página' => [true, 'page.open', 'persistent', 0];
        yield 'página breve' => [false, 'page.open', 'micro', 3000];
        yield 'página, otra cosa' => [false, 'page.close', 'persistent', 0];
        foreach (ActionConsumer::COMMERCE as $commerce) {
            yield $commerce => [true, "commerce.$commerce", 'persistent', 0];
            yield "$commerce breve" => [false, "commerce.$commerce", 'micro', 3000];
        }
        yield 'breve sin duración' => [false, 'effect.snow', 'micro', 0];
        yield 'breve demasiado largo' => [false, 'effect.snow', 'micro', 60000];
        yield 'continuo con tope' => [false, 'effect.snow', 'persistent', 10];
        yield 'efecto desconocido' => [false, 'effect.lava', 'persistent', 0];
        yield 'webhook' => [false, 'automation.webhook', 'persistent', 0];
        yield 'sin familia' => [false, 'snow', 'persistent', 0];
    }
}

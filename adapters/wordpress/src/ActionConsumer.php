<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;

/** Suscriptor del Action Bus. Guarda lo que WordPress sabe hacer e ignora lo demás en silencio. */
final class ActionConsumer
{
    public const EFFECTS = ['snow', 'rain', 'leaves', 'petals', 'hearts', 'confetti', 'fireworks', 'lights', 'lanterns', 'lensflare'];
    public const CONTENT = ['banner', 'countdown', 'popup'];
    public const COMMERCE = ['discount', 'coupon', 'label', 'presale'];
    public const PAGES = ['page'];
    public const MAX_MICRO_MS = 10000;

    /** @var list<ActionMessage> */
    private array $messages = [];

    public function __invoke(ActionMessage $message): void
    {
        if ($this->accepts($message)) {
            $this->messages[] = $message;
        }
    }

    public function accepts(ActionMessage $message): bool
    {
        [$family, $name] = explode('.', $message->action, 2) + ['', ''];
        $endless = $message->mode === 'persistent' && $message->durationMs === 0;

        return match ($family) {
            'content' => $endless && in_array($name, self::CONTENT, true),
            'commerce' => $endless && in_array($name, self::COMMERCE, true),
            'page' => $endless && $name === 'open',
            'effect' => in_array($name, self::EFFECTS, true)
                && ($endless || ($message->mode === 'micro' && $message->durationMs > 0 && $message->durationMs <= self::MAX_MICRO_MS)),
            default => false,
        };
    }

    /** @return list<ActionMessage> */
    public function messages(string $family): array
    {
        return array_values(array_filter(
            $this->messages,
            static fn (ActionMessage $m): bool => str_starts_with($m->action, $family . '.')
        ));
    }
}

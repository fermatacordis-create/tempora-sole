<?php

declare(strict_types=1);

namespace Tempora;

/**
 * Revisión anual de los calendarios (data/calendar-review.json).
 * La usan la preparación de versiones y el aviso que ve el administrador.
 */
final class CalendarReview
{
    /** Desde octubre se exige el año siguiente: los calendarios oficiales ya están publicados. */
    private const FROM_MONTH = 10;

    /** @param array<string, array{year:?int,how?:string}> $packs */
    public function __construct(private array $packs) {}

    public static function fromFile(string $file): self
    {
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;

        return new self(is_array($data['packs'] ?? null) ? $data['packs'] : []);
    }

    public static function targetYear(\DateTimeImmutable $now): int
    {
        return (int) $now->format('Y') + ((int) $now->format('n') >= self::FROM_MONTH ? 1 : 0);
    }

    /**
     * @param list<string> $packIds
     * @return list<string> calendarios sin revisar para ese año
     */
    public function pending(array $packIds, int $year): array
    {
        return array_values(array_filter(
            $packIds,
            fn (string $id): bool => (int) ($this->packs[$id]['year'] ?? 0) < $year
        ));
    }
}

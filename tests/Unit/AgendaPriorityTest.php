<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Site\Agenda;

/** La prioridad de un aviso cuando coincide con otros: primero, normal o último. */
final class AgendaPriorityTest extends TestCase
{
    public function testPriorityKeepsOnlyKnownValues(): void
    {
        self::assertSame('high', Agenda::normalize(['prio' => 'high'])['prio']);
        self::assertSame('low', Agenda::normalize(['prio' => 'low'])['prio']);
        self::assertSame('normal', Agenda::normalize([])['prio']);
        self::assertSame('normal', Agenda::normalize(['prio' => 'urgent'])['prio']);
    }
}

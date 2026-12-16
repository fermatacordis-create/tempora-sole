<?php

declare(strict_types=1);

namespace Tempora\Scheduler;

enum Phase: string
{
    case OffsetDays = 'offset_days';
    case OffsetHours = 'offset_hours';
    case During = 'during';
    case After = 'after';
}

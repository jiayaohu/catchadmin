<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum OutboundType: int implements Enum
{
    case Sale = 1;
    case Requisition = 2;
    case Damage = 3;
    case Other = 4;

    public function value(): int
    {
        return match ($this) {
            self::Sale => 1,
            self::Requisition => 2,
            self::Damage => 3,
            self::Other => 4,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Sale => '销售',
            self::Requisition => '领用',
            self::Damage => '报损',
            self::Other => '其他',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

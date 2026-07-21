<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum OutboundSource: int implements Enum
{
    case Manual = 1;
    case Scan = 2;

    public function value(): int
    {
        return match ($this) {
            self::Manual => 1,
            self::Scan => 2,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Manual => '人工出库',
            self::Scan => '扫码出库',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

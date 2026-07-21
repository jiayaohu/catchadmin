<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum OrderSource: int implements Enum
{
    case Online = 1;
    case Manual = 2;

    public function value(): int
    {
        return match ($this) {
            self::Online => 1,
            self::Manual => 2,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Online => '线上订货',
            self::Manual => '手工建单',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

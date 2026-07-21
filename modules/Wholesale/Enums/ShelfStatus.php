<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum ShelfStatus: int implements Enum
{
    case On = 1;
    case Off = 2;

    public function value(): int
    {
        return match ($this) {
            self::On => 1,
            self::Off => 2,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::On => '上架',
            self::Off => '下架',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

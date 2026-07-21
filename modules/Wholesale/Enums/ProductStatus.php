<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum ProductStatus: int implements Enum
{
    case Enabled = 1;
    case Disabled = 2;

    public function value(): int
    {
        return match ($this) {
            self::Enabled => 1,
            self::Disabled => 2,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Enabled => '启用',
            self::Disabled => '停用',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

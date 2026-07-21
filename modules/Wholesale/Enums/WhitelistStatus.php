<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum WhitelistStatus: int implements Enum
{
    case Pending = 1;
    case Approved = 2;
    case Rejected = 3;

    public function value(): int
    {
        return match ($this) {
            self::Pending => 1,
            self::Approved => 2,
            self::Rejected => 3,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Pending => '待审核',
            self::Approved => '已通过',
            self::Rejected => '已拒绝',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum OrderStatus: int implements Enum
{
    case PendingPayment = 1;
    case Confirmed = 2;
    case Shipped = 3;
    case Completed = 4;
    case Cancelled = 5;

    public function value(): int
    {
        return match ($this) {
            self::PendingPayment => 1,
            self::Confirmed => 2,
            self::Shipped => 3,
            self::Completed => 4,
            self::Cancelled => 5,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::PendingPayment => '待确认转款',
            self::Confirmed => '已确认(待发货)',
            self::Shipped => '已发货',
            self::Completed => '已完成',
            self::Cancelled => '已取消',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

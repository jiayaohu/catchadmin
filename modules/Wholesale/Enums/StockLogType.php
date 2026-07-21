<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum StockLogType: int implements Enum
{
    case In = 1;
    case Out = 2;

    public function value(): int
    {
        return match ($this) {
            self::In => 1,
            self::Out => 2,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::In => '入库',
            self::Out => '出库',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

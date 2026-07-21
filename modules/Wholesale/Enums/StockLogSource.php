<?php

declare(strict_types=1);

namespace Modules\Wholesale\Enums;

use Catch\Enums\Enum;

enum StockLogSource: int implements Enum
{
    case Init = 1;
    case ManualIn = 2;
    case ManualOut = 3;
    case ScanOut = 4;
    case OrderShip = 5;

    public function value(): int
    {
        return match ($this) {
            self::Init => 1,
            self::ManualIn => 2,
            self::ManualOut => 3,
            self::ScanOut => 4,
            self::OrderShip => 5,
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::Init => '初始建档',
            self::ManualIn => '人工入库',
            self::ManualOut => '人工出库',
            self::ScanOut => '扫码出库',
            self::OrderShip => '订货发货',
        };
    }

    public function assert(mixed $value): bool
    {
        return $this->value() == $value;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Wholesale\Services;

use Catch\Exceptions\FailedException;
use Modules\Wholesale\Models\Product;
use Modules\Wholesale\Models\ProductSku;

class BarcodeService
{
    /**
     * 当日序号位数：6 位可容纳 000001～999999（约 100 万/天，覆盖 10 万批量导入）
     */
    private const SEQ_LENGTH = 6;

    private const SEQ_MAX = 999999;

    /**
     * 生成商品产品编码：P + Ymd + 6位当日流水
     */
    public function generateProductCode(): string
    {
        return $this->generateDailyCode(
            'P',
            Product::query(),
            'code',
            '当日产品编码已用尽，请明日再试'
        );
    }

    /**
     * 生成 SKU 条码：WS + Ymd + 6位当日流水
     * 例：WS20260720000001
     */
    public function generateBarcode(): string
    {
        return $this->generateDailyCode(
            'WS',
            ProductSku::query(),
            'barcode',
            '当日条码已用尽，请明日再试'
        );
    }

    /**
     * @deprecated 使用 generateBarcode
     */
    public function generate(): string
    {
        return $this->generateBarcode();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    protected function generateDailyCode(string $typePrefix, $query, string $column, string $exhaustedMessage): string
    {
        $prefix = $typePrefix . date('Ymd');
        $next = $this->resolveNextSeq($prefix, (clone $query), $column);

        $maxTries = 200;
        for ($i = 0; $i < $maxTries; $i++) {
            $seq = $next + $i;
            if ($seq > self::SEQ_MAX) {
                throw new FailedException($exhaustedMessage);
            }

            $code = $prefix . str_pad((string) $seq, self::SEQ_LENGTH, '0', STR_PAD_LEFT);
            $exists = (clone $query)->where($column, $code)->exists();
            if (! $exists) {
                return $code;
            }
        }

        throw new FailedException($exhaustedMessage);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    protected function resolveNextSeq(string $prefix, $query, string $column): int
    {
        $last = $query
            ->where($column, 'like', $prefix . '%')
            ->orderByDesc($column)
            ->value($column);

        if (! is_string($last) || ! str_starts_with($last, $prefix)) {
            return 1;
        }

        $tail = substr($last, strlen($prefix));
        if ($tail === '' || ! ctype_digit($tail)) {
            return 1;
        }

        return ((int) $tail) + 1;
    }
}

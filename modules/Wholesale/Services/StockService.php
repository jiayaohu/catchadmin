<?php

declare(strict_types=1);

namespace Modules\Wholesale\Services;

use Catch\Exceptions\FailedException;
use Illuminate\Support\Facades\DB;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Enums\StockLogType;
use Modules\Wholesale\Models\Product;
use Modules\Wholesale\Models\ProductSku;
use Modules\Wholesale\Models\StockLog;

class StockService
{
    /**
     * 增加 SKU 库存并写流水，同步商品合计库存
     */
    public function increase(
        int $skuId,
        int $qty,
        StockLogSource $source,
        string $refNo = '',
        string $remark = ''
    ): ProductSku {
        if ($qty < 1) {
            throw new FailedException('变动数量必须为正整数');
        }

        return DB::transaction(function () use ($skuId, $qty, $source, $refNo, $remark) {
            /** @var ProductSku|null $sku */
            $sku = ProductSku::query()->lockForUpdate()->find($skuId);
            if (! $sku) {
                throw new FailedException('规格不存在');
            }

            /** @var Product|null $product */
            $product = Product::query()->lockForUpdate()->find($sku->product_id);
            if (! $product) {
                throw new FailedException('商品不存在');
            }
            if ((int) $product->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用商品不可入库');
            }
            if ((int) $sku->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用规格不可入库');
            }

            $before = (int) $sku->stock_qty;
            $after = $before + $qty;
            $sku->stock_qty = $after;
            $sku->updated_at = time();
            $sku->save();

            $this->syncProductStock($product);
            $this->writeLog($product, $sku, StockLogType::In, $source, $qty, $before, $after, $refNo, $remark);

            return $sku->refresh();
        });
    }

    /**
     * 扣减 SKU 库存并写流水（禁止超卖）
     */
    public function decrease(
        int $skuId,
        int $qty,
        StockLogSource $source,
        string $refNo = '',
        string $remark = ''
    ): ProductSku {
        if ($qty < 1) {
            throw new FailedException('变动数量必须为正整数');
        }

        return DB::transaction(function () use ($skuId, $qty, $source, $refNo, $remark) {
            /** @var ProductSku|null $sku */
            $sku = ProductSku::query()->lockForUpdate()->find($skuId);
            if (! $sku) {
                throw new FailedException('规格不存在');
            }

            /** @var Product|null $product */
            $product = Product::query()->lockForUpdate()->find($sku->product_id);
            if (! $product) {
                throw new FailedException('商品不存在');
            }
            if ((int) $product->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用商品不可出库');
            }
            if ((int) $sku->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用规格不可出库');
            }

            $before = (int) $sku->stock_qty;
            if ($qty > $before) {
                throw new FailedException(sprintf(
                    '库存不足：%s/%s 当前库存 %d，需扣减 %d',
                    $product->name,
                    $sku->spec,
                    $before,
                    $qty
                ));
            }

            $after = $before - $qty;
            $sku->stock_qty = $after;
            $sku->updated_at = time();
            $sku->save();

            $this->syncProductStock($product);
            $this->writeLog($product, $sku, StockLogType::Out, $source, -$qty, $before, $after, $refNo, $remark);

            return $sku->refresh();
        });
    }

    public function syncProductStock(Product $product): void
    {
        $total = (int) ProductSku::query()
            ->where('product_id', $product->id)
            ->sum('stock_qty');
        $product->stock_qty = $total;
        $product->updated_at = time();
        $product->save();
    }

    protected function writeLog(
        Product $product,
        ProductSku $sku,
        StockLogType $type,
        StockLogSource $source,
        int $changeQty,
        int $before,
        int $after,
        string $refNo,
        string $remark
    ): void {
        StockLog::query()->create([
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'spec' => $sku->spec,
            'barcode' => $sku->barcode,
            'type' => $type->value(),
            'source' => $source->value(),
            'change_qty' => $changeQty,
            'before_qty' => $before,
            'after_qty' => $after,
            'ref_no' => $refNo,
            'remark' => $remark,
            'creator_id' => auth()->id() ?? 0,
            'created_at' => time(),
            'updated_at' => time(),
            'deleted_at' => 0,
        ]);
    }
}

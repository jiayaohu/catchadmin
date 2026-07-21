<?php

declare(strict_types=1);

namespace Modules\Wholesale\Import;

use Catch\Support\Excel\Import;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\ShelfStatus;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Models\Product as ProductModel;
use Modules\Wholesale\Models\ProductSku;
use Modules\Wholesale\Services\BarcodeService;
use Modules\Wholesale\Services\StockService;

/**
 * Excel 列：名称 | 编码(忽略,系统生成) | 规格 | 单位 | 分类 | 批发价 | 初始库存 | 备注
 * 导入仍建默认单规格，后台可再补多规格
 */
class Product extends Import
{
    public function collection(Collection $rows): void
    {
        $barcodeService = app(BarcodeService::class);
        $stockService = app(StockService::class);

        $rows->each(function ($row) use ($barcodeService, $stockService) {
            $name = trim((string) ($row[0] ?? ''));
            if ($name === '') {
                return;
            }

            $initStock = (int) ($row[6] ?? 0);
            $spec = trim((string) ($row[2] ?? '')) ?: '默认';

            DB::transaction(function () use ($row, $name, $initStock, $spec, $barcodeService, $stockService) {
                $code = $barcodeService->generateProductCode();
                $product = ProductModel::query()->create([
                    'name' => $name,
                    'code' => $code,
                    'barcode' => '',
                    'spec' => $spec,
                    'unit' => trim((string) ($row[3] ?? '')) ?: '个',
                    'category' => trim((string) ($row[4] ?? '')),
                    'cover' => '',
                    'detail' => '',
                    'wholesale_price' => (float) ($row[5] ?? 0),
                    'stock_qty' => 0,
                    'min_stock' => 0,
                    'tryon_asset' => '',
                    'status' => ProductStatus::Enabled->value(),
                    'shelf_status' => ShelfStatus::Off->value(),
                    'remark' => trim((string) ($row[7] ?? '')),
                    'creator_id' => auth()->id() ?? 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                    'deleted_at' => 0,
                ]);

                $sku = ProductSku::query()->create([
                    'product_id' => $product->id,
                    'spec' => $spec,
                    'sku_code' => $code . '-' . $spec,
                    'barcode' => $barcodeService->generateBarcode(),
                    'stock_qty' => 0,
                    'status' => ProductStatus::Enabled->value(),
                    'sort' => 10,
                    'creator_id' => auth()->id() ?? 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                    'deleted_at' => 0,
                ]);

                if ($initStock > 0) {
                    $stockService->increase(
                        (int) $sku->id,
                        $initStock,
                        StockLogSource::Init,
                        '',
                        ''
                    );
                } else {
                    $stockService->syncProductStock($product);
                }
            });
        });
    }
}

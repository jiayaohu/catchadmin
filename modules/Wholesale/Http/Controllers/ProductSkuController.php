<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Illuminate\Http\Request;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Models\ProductSku;

class ProductSkuController extends Controller
{
    /**
     * 下拉选项：扁平化启用规格（出入库/订货选用）
     */
    public function options(Request $request): mixed
    {
        $keyword = trim((string) $request->get('name', ''));
        $barcode = trim((string) $request->get('barcode', ''));

        $query = ProductSku::query()
            ->with(['product' => fn ($q) => $q->select(['id', 'name', 'code', 'unit', 'wholesale_price', 'status'])])
            ->where('status', ProductStatus::Enabled->value())
            ->whereHas('product', fn ($q) => $q->where('status', ProductStatus::Enabled->value()))
            ->orderBy('product_id')
            ->orderBy('sort')
            ->orderBy('id');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('spec', 'like', '%' . $keyword . '%')
                    ->orWhere('barcode', 'like', '%' . $keyword . '%')
                    ->orWhereHas('product', function ($pq) use ($keyword) {
                        $pq->where(function ($inner) use ($keyword) {
                            $inner->where('name', 'like', '%' . $keyword . '%')
                                ->orWhere('code', 'like', '%' . $keyword . '%');
                        });
                    });
            });
        }
        if ($barcode !== '') {
            $query->where('barcode', 'like', '%' . $barcode . '%');
        }

        return $query->limit(100)->get()->map(function (ProductSku $sku) {
            $product = $sku->product;

            return [
                'id' => $sku->id,
                'sku_id' => $sku->id,
                'product_id' => $sku->product_id,
                'name' => $product?->name ?? '',
                'code' => $product?->code ?? '',
                'spec' => $sku->spec,
                'barcode' => $sku->barcode,
                'stock_qty' => (int) $sku->stock_qty,
                'unit' => $product?->unit ?? '个',
                'wholesale_price' => $product?->wholesale_price ?? 0,
                'label' => sprintf(
                    '%s / %s / %s / 库存%d',
                    $product?->name ?? '',
                    $sku->spec,
                    $sku->barcode,
                    (int) $sku->stock_qty
                ),
            ];
        })->values();
    }
}

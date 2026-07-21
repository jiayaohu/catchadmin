<?php

declare(strict_types=1);

namespace App\Services\Mp;

use Catch\Exceptions\FailedException;
use Illuminate\Http\Request;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\ShelfStatus;
use Modules\Wholesale\Models\Category;
use Modules\Wholesale\Models\CompanyConfig;
use Modules\Wholesale\Models\Product;

/**
 * 小程序目录数据：分类 / 商品 / 公司配置（读管理台数据）
 */
class CatalogService
{
    public function companyConfig(): array
    {
        $result = [];
        CompanyConfig::query()
            ->where('status', 1)
            ->orderBy('id')
            ->get(['key', 'value'])
            ->each(function (CompanyConfig $item) use (&$result) {
                $result[(string) $item->key] = (string) ($item->value ?? '');
            });

        return $result;
    }

    public function categories(): array
    {
        return Category::query()
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'name', 'image', 'sort'])
            ->map(fn (Category $item) => [
                'id' => (int) $item->id,
                'name' => (string) ($item->name ?? ''),
                'image' => (string) ($item->image ?? ''),
                'sort' => (int) ($item->sort ?? 0),
            ])
            ->values()
            ->all();
    }

    public function products(Request $request): array
    {
        $query = Product::query()
            ->where('status', ProductStatus::Enabled->value())
            ->where('shelf_status', ShelfStatus::On->value())
            ->with(['skus' => function ($q) {
                $q->where('status', 1)->orderBy('sort')->orderBy('id');
            }]);

        $categoryId = (int) $request->input('category_id', 0);
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        $keyword = trim((string) ($request->input('keyword', $request->input('name', ''))));
        if ($keyword !== '') {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $sort = (string) $request->input('sort', 'all');
        if ($sort === 'new') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif ($sort === 'sales') {
            $query->orderByDesc('stock_qty')->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        $limit = max(1, min(100, (int) $request->input('limit', 50)));
        $page = max(1, (int) $request->input('page', 1));
        $paginator = $query->paginate($limit, ['*'], 'page', $page);

        $list = collect($paginator->items())
            ->map(fn (Product $item) => $this->formatProduct($item))
            ->values()
            ->all();

        return [
            'data' => $list,
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ];
    }

    public function productDetail(mixed $id): array
    {
        /** @var Product|null $product */
        $product = Product::query()
            ->where('status', ProductStatus::Enabled->value())
            ->where('shelf_status', ShelfStatus::On->value())
            ->with(['skus' => function ($q) {
                $q->where('status', 1)->orderBy('sort')->orderBy('id');
            }])
            ->find($id);

        if (! $product) {
            throw new FailedException('商品不存在或未上架');
        }

        return $this->formatProduct($product, true);
    }

    protected function formatProduct(Product $product, bool $withDetail = false): array
    {
        $skus = $product->skus?->map(fn ($sku) => [
            'id' => (int) $sku->id,
            'spec' => (string) ($sku->spec ?? ''),
            'sku_code' => (string) ($sku->sku_code ?? ''),
            'barcode' => (string) ($sku->barcode ?? ''),
            'stock_qty' => (int) ($sku->stock_qty ?? 0),
        ])->values()->all() ?? [];

        $stockQty = (int) ($product->stock_qty ?? 0);
        if ($stockQty <= 0 && count($skus) > 0) {
            $stockQty = (int) array_sum(array_column($skus, 'stock_qty'));
        }

        $createdAt = $product->getRawOriginal('created_at') ?? 0;
        if (! is_numeric($createdAt)) {
            $createdAt = 0;
        }

        $data = [
            'id' => (int) $product->id,
            'name' => (string) ($product->name ?? ''),
            'code' => (string) ($product->code ?? ''),
            'spec' => (string) ($product->spec ?? ''),
            'unit' => (string) ($product->unit ?? ''),
            'category_id' => (int) ($product->category_id ?? 0),
            'category' => (string) ($product->category ?? ''),
            'cover' => (string) ($product->cover ?? ''),
            'wholesale_price' => (float) ($product->wholesale_price ?? 0),
            'stock_qty' => $stockQty,
            'min_stock' => (int) ($product->min_stock ?? 0),
            'created_at' => (int) $createdAt,
            'skus' => $skus,
        ];

        if ($withDetail) {
            $data['detail'] = (string) ($product->detail ?? '');
            $data['tryon_asset'] = (string) ($product->tryon_asset ?? '');
            $data['remark'] = (string) ($product->remark ?? '');
        }

        return $data;
    }
}

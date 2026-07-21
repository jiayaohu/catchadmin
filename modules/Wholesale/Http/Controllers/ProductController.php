<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Catch\Exceptions\FailedException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\ShelfStatus;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Http\Requests\ProductRequest;
use Modules\Wholesale\Import\Product as ProductImport;
use Modules\Wholesale\Models\Category;
use Modules\Wholesale\Models\Product;
use Modules\Wholesale\Models\ProductSku;
use Modules\Wholesale\Services\BarcodeService;
use Modules\Wholesale\Services\StockService;

class ProductController extends Controller
{
    public function __construct(
        protected readonly Product $model,
        protected readonly BarcodeService $barcodeService,
        protected readonly StockService $stockService,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->setBeforeGetList(function ($query) {
            $barcode = trim((string) request()->get('barcode', ''));
            if ($barcode !== '') {
                $query->whereHas('skus', fn ($q) => $q->where('barcode', 'like', '%' . $barcode . '%'));
            }

            return $query->with(['skus' => fn ($q) => $q->orderBy('sort')->orderBy('id')]);
        })->getList();
    }

    public function store(ProductRequest $request): mixed
    {
        $data = $request->validated();
        $skusInput = $data['skus'] ?? [];
        unset($data['skus'], $data['barcode'], $data['code'], $data['stock_qty']);

        if (! is_array($skusInput) || count($skusInput) < 1) {
            throw new FailedException('请至少添加一个规格');
        }

        $data = $this->fillCategory($data);
        $data['code'] = $this->barcodeService->generateProductCode();
        $data['barcode'] = '';
        $data['stock_qty'] = 0;
        $data['status'] = (int) ($data['status'] ?? ProductStatus::Enabled->value());
        $data['shelf_status'] = (int) ($data['shelf_status'] ?? ShelfStatus::Off->value());
        $data['unit'] = $data['unit'] ?? '个';
        $data['creator_id'] = auth()->id() ?? 0;
        $data['created_at'] = time();
        $data['updated_at'] = time();
        $data['deleted_at'] = 0;

        return DB::transaction(function () use ($data, $skusInput) {
            /** @var Product $product */
            $product = $this->model->newQuery()->create($data);
            $this->syncSkus($product, $skusInput, true);
            $this->stockService->syncProductStock($product);

            $product = $product->fresh(['skus']);
            if ($product) {
                $product->wasRecentlyCreated = false;
            }

            return $product;
        });
    }

    public function show(mixed $id): mixed
    {
        // getForm() 不含 id，会导致关联 skus 按 product_id 加载失败
        $columns = array_values(array_unique(array_merge(['id'], $this->model->getForm())));
        $product = $this->model->firstBy($id, columns: $columns);
        if ($product) {
            $product->load(['skus' => fn ($q) => $q->orderBy('sort')->orderBy('id')]);
        }

        return $product;
    }

    public function update(mixed $id, ProductRequest $request): mixed
    {
        $data = $request->validated();
        $skusInput = $data['skus'] ?? null;
        unset($data['skus'], $data['barcode'], $data['code'], $data['stock_qty']);
        $data = $this->fillCategory($data);
        $data['updated_at'] = time();

        return DB::transaction(function () use ($id, $data, $skusInput) {
            $this->model->updateBy($id, $data);

            /** @var Product|null $product */
            $product = $this->model->newQuery()->find($id);
            if (! $product) {
                throw new FailedException('商品不存在');
            }

            if (is_array($skusInput)) {
                if (count($skusInput) < 1) {
                    throw new FailedException('请至少保留一个规格');
                }
                $this->syncSkus($product, $skusInput, false);
                $this->stockService->syncProductStock($product);
            }

            return $product->fresh(['skus']);
        });
    }

    /**
     * 同步规格：新建自动生成条码；编辑可增删改（有库存不可删）
     */
    protected function syncSkus(Product $product, array $skusInput, bool $isCreate): void
    {
        $keepIds = [];
        $seenSpecs = [];

        foreach ($skusInput as $index => $row) {
            $spec = trim((string) ($row['spec'] ?? ''));
            if ($spec === '') {
                throw new FailedException('规格名称不能为空');
            }
            $specKey = mb_strtolower($spec);
            if (isset($seenSpecs[$specKey])) {
                throw new FailedException('规格名称重复：' . $spec);
            }
            $seenSpecs[$specKey] = true;

            $skuId = (int) ($row['id'] ?? 0);
            $initStock = (int) ($row['stock_qty'] ?? 0);
            $sort = (int) ($row['sort'] ?? (($index + 1) * 10));
            $status = (int) ($row['status'] ?? ProductStatus::Enabled->value());

            /** @var ProductSku|null $sku */
            $sku = null;
            if (! $isCreate) {
                if ($skuId > 0) {
                    $sku = ProductSku::query()->where('product_id', $product->id)->find($skuId);
                }
                // 无 id 时按规格名回落匹配，避免编辑时误删再建
                if (! $sku) {
                    $sku = ProductSku::query()
                        ->where('product_id', $product->id)
                        ->where('spec', $spec)
                        ->first();
                }
            }

            if ($sku) {
                $sku->spec = $spec;
                $sku->sku_code = $product->code . '-' . $spec;
                $sku->sort = $sort;
                $sku->status = $status;
                $sku->updated_at = time();
                $sku->save();
                $keepIds[] = $sku->id;
                continue;
            }

            $barcode = $this->barcodeService->generateBarcode();
            /** @var ProductSku $sku */
            $sku = ProductSku::query()->create([
                'product_id' => $product->id,
                'spec' => $spec,
                'sku_code' => $product->code . '-' . $spec,
                'barcode' => $barcode,
                'stock_qty' => 0,
                'status' => $status,
                'sort' => $sort,
                'creator_id' => auth()->id() ?? 0,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);
            $keepIds[] = $sku->id;

            if ($initStock > 0) {
                $this->stockService->increase(
                    (int) $sku->id,
                    $initStock,
                    StockLogSource::Init,
                    '',
                    ''
                );
            }
        }

        if (! $isCreate) {
            $toDelete = ProductSku::query()
                ->where('product_id', $product->id)
                ->whereNotIn('id', $keepIds)
                ->get();
            foreach ($toDelete as $sku) {
                if ((int) $sku->stock_qty > 0) {
                    throw new FailedException(sprintf('规格「%s」仍有库存 %d，无法删除', $sku->spec, $sku->stock_qty));
                }
                $sku->deleteBy($sku->id);
            }
        }
    }

    protected function fillCategory(array $data): array
    {
        $categoryId = (int) ($data['category_id'] ?? 0);
        $data['category_id'] = $categoryId;
        if ($categoryId > 0) {
            $name = Category::query()->where('id', $categoryId)->value('name');
            $data['category'] = (string) ($name ?? '');
        } else {
            $data['category'] = '';
        }

        return $data;
    }

    public function destroy(mixed $id): mixed
    {
        return $this->model->deleteBy($id);
    }

    public function enable(mixed $id, Request $request): mixed
    {
        $field = (string) $request->input('field', 'status');
        if (! in_array($field, ['status', 'shelf_status'], true)) {
            $field = 'status';
        }

        return $this->model->toggleBy($id, $field);
    }

    public function shelf(mixed $id): mixed
    {
        /** @var Product|null $product */
        $product = $this->model->newQuery()->find($id);
        if (! $product) {
            throw new FailedException('商品不存在');
        }
        $product->shelf_status = (int) $product->shelf_status === ShelfStatus::On->value()
            ? ShelfStatus::Off->value()
            : ShelfStatus::On->value();
        $product->updated_at = time();
        $product->save();

        return $product->fresh(['skus']);
    }

    /**
     * 按 SKU 条码查找，返回商品编码 + 规格库存
     */
    public function findByBarcode(Request $request): mixed
    {
        $barcode = trim((string) $request->get('barcode', ''));
        if ($barcode === '') {
            throw new FailedException('请输入条码');
        }

        /** @var ProductSku|null $sku */
        $sku = ProductSku::query()->where('barcode', $barcode)->first();
        if (! $sku) {
            throw new FailedException('未匹配到商品规格');
        }

        /** @var Product|null $product */
        $product = Product::query()->find($sku->product_id);
        if (! $product) {
            throw new FailedException('商品不存在');
        }
        if ((int) $product->status !== ProductStatus::Enabled->value()) {
            throw new FailedException('该商品已停用');
        }
        if ((int) $sku->status !== ProductStatus::Enabled->value()) {
            throw new FailedException('该规格已停用');
        }

        return [
            'sku_id' => $sku->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'spec' => $sku->spec,
            'barcode' => $sku->barcode,
            'unit' => $product->unit,
            'stock_qty' => (int) $sku->stock_qty,
            'wholesale_price' => $product->wholesale_price,
            'cover' => $product->cover,
        ];
    }

    public function import(Request $request, ProductImport $import): mixed
    {
        return $import->import($request->file('file'));
    }
}

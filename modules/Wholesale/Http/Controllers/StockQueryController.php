<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Models\Product;

/**
 * 库存查询（只读）
 */
class StockQueryController extends Controller
{
    public function __construct(
        protected readonly Product $model,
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
}

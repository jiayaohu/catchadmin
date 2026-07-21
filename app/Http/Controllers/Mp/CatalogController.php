<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mp;

use App\Http\Controllers\Controller;
use App\Services\Mp\CatalogService;
use Illuminate\Http\Request;

/**
 * 小程序目录：公司配置 / 分类 / 商品（读管理台存储数据）
 */
class CatalogController extends Controller
{
    public function __construct(
        protected readonly CatalogService $catalogService,
    ) {
    }

    public function company(): array
    {
        return $this->catalogService->companyConfig();
    }

    public function categories(): array
    {
        return $this->catalogService->categories();
    }

    public function products(Request $request): array
    {
        return $this->catalogService->products($request);
    }

    public function productShow(mixed $id): array
    {
        return $this->catalogService->productDetail($id);
    }
}

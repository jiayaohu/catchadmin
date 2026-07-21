<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Illuminate\Http\Request;
use Modules\Wholesale\Enums\OutboundSource;
use Modules\Wholesale\Http\Requests\StockOutboundRequest;
use Modules\Wholesale\Models\StockOutbound;
use Modules\Wholesale\Services\StockBillService;

class StockOutboundController extends Controller
{
    public function __construct(
        protected readonly StockOutbound $model,
        protected readonly StockBillService $billService,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->setBeforeGetList(function ($query) {
            return $query->with(['items']);
        })->getList();
    }

    public function show(mixed $id): mixed
    {
        return $this->model->newQuery()->with(['items'])->findOrFail($id);
    }

    public function store(StockOutboundRequest $request): mixed
    {
        $outbound = $this->billService->createOutbound($request->validated(), OutboundSource::Manual);
        // Laravel 对新建 Model 默认 201，Catch 只包装 200，导致前端误判 Error
        $outbound->wasRecentlyCreated = false;

        return $outbound;
    }

    /**
     * 扫码出库
     */
    public function scan(Request $request): mixed
    {
        $outbound = $this->billService->scanOutbound(
            (string) $request->input('barcode', ''),
            (int) $request->input('qty', 1),
            (int) $request->input('outbound_type', 1),
            (string) $request->input('remark', '')
        );
        $outbound->wasRecentlyCreated = false;

        return $outbound;
    }
}

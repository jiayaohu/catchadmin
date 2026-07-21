<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Http\Requests\StockInboundRequest;
use Modules\Wholesale\Models\StockInbound;
use Modules\Wholesale\Services\StockBillService;

class StockInboundController extends Controller
{
    public function __construct(
        protected readonly StockInbound $model,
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

    public function store(StockInboundRequest $request): mixed
    {
        $inbound = $this->billService->createInbound($request->validated());
        $inbound->wasRecentlyCreated = false;

        return $inbound;
    }
}

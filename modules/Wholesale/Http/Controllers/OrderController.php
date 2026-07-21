<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Illuminate\Http\Request;
use Modules\Wholesale\Http\Requests\OrderRequest;
use Modules\Wholesale\Models\Order;
use Modules\Wholesale\Services\OrderService;

class OrderController extends Controller
{
    public function __construct(
        protected readonly Order $model,
        protected readonly OrderService $orderService,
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
        return $this->model->newQuery()->with(['items', 'mpUser'])->findOrFail($id);
    }

    /**
     * 手工建单
     */
    public function store(OrderRequest $request): mixed
    {
        $order = $this->orderService->createManual($request->validated());
        $order->wasRecentlyCreated = false;

        return $order;
    }

    public function confirm(mixed $id): mixed
    {
        return $this->orderService->confirmPayment((int) $id);
    }

    public function ship(mixed $id, Request $request): mixed
    {
        return $this->orderService->ship(
            (int) $id,
            trim((string) $request->input('express_company', '')),
            trim((string) $request->input('express_no', ''))
        );
    }

    public function complete(mixed $id): mixed
    {
        return $this->orderService->complete((int) $id);
    }

    public function cancel(mixed $id): mixed
    {
        return $this->orderService->cancel((int) $id);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Models\StockLog;

class StockLogController extends Controller
{
    public function __construct(
        protected readonly StockLog $model,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->getList();
    }

    public function show(mixed $id): mixed
    {
        return $this->model->firstBy($id);
    }
}

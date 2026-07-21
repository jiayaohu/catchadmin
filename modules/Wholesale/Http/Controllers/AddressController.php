<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Models\Address;

class AddressController extends Controller
{
    public function __construct(
        protected readonly Address $model,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->setBeforeGetList(function ($query) {
            return $query->with(['mpUser:id,contact_name,mobile,nickname,shop_name']);
        })->getList();
    }

    public function show(mixed $id): mixed
    {
        return $this->model->newQuery()->with(['mpUser'])->findOrFail($id);
    }
}

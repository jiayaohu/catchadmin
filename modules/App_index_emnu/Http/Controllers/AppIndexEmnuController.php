<?php

declare(strict_types=1);

namespace Modules\App_index_emnu\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Illuminate\Http\Request;
use Modules\App_index_emnu\Models\AppIndexEmnu;

/**
 * @class AppIndexEmnuController
 */
class AppIndexEmnuController extends Controller
{
    /**
     * @param AppIndexEmnu $model
     */
    public function __construct(
        protected readonly AppIndexEmnu $model,
    ) {
    }

    /**
     * 列表
     *
     * @return mixed
     */
    public function index(): mixed
    {
        return $this->model->getList();
    }

    /**
     * 保存数据
     *
     * @param Request $request
     * @return mixed
     */
    public function store(Request $request): mixed
    {
        return $this->model->storeBy($request->all());
    }

    /**
     * 展示数据
     *
     * @param mixed $id
     * @return mixed
     */
    public function show(mixed $id): mixed
    {
        return $this->model->firstBy($id, columns: $this->model->getForm());
    }

    /**
     * 更新数据
     *
     * @param mixed $id
     * @param Request $request
     * @return mixed
     */
    public function update(mixed $id, Request $request): mixed
    {
        return $this->model->updateBy($id, $request->all());
    }

    /**
     * 删除数据
     *
     * @param mixed $id
     * @return mixed
     */
    public function destroy(mixed $id): mixed
    {
        return $this->model->deleteBy($id);
    }
}

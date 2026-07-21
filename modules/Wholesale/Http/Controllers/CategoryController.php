<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Http\Requests\CategoryRequest;
use Modules\Wholesale\Models\Category;

class CategoryController extends Controller
{
    public function __construct(
        protected readonly Category $model,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->getList();
    }

    /**
     * 下拉选项（仅启用）
     */
    public function options(): mixed
    {
        return $this->model->newQuery()
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    public function store(CategoryRequest $request): mixed
    {
        $data = $request->validated();
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['status'] = (int) ($data['status'] ?? 1);
        $data['image'] = (string) ($data['image'] ?? '');
        $data['remark'] = (string) ($data['remark'] ?? '');
        $data['creator_id'] = auth()->id() ?? 0;
        $data['created_at'] = time();
        $data['updated_at'] = time();
        $data['deleted_at'] = 0;

        $row = $this->model->newQuery()->create($data);
        $row->wasRecentlyCreated = false;

        return $row;
    }

    public function show(mixed $id): mixed
    {
        $columns = array_values(array_unique(array_merge(['id'], $this->model->getForm())));

        return $this->model->firstBy($id, columns: $columns);
    }

    public function update(mixed $id, CategoryRequest $request): mixed
    {
        $data = $request->validated();
        $data['updated_at'] = time();

        return $this->model->updateBy($id, $data);
    }

    public function destroy(mixed $id): mixed
    {
        return $this->model->deleteBy($id);
    }

    public function enable(mixed $id): mixed
    {
        return $this->model->toggleBy($id);
    }
}

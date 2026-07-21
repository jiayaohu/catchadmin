<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Controllers;

use Catch\Base\CatchController as Controller;
use Modules\Wholesale\Http\Requests\CompanyConfigRequest;
use Modules\Wholesale\Models\CompanyConfig;

class CompanyConfigController extends Controller
{
    public function __construct(
        protected readonly CompanyConfig $model,
    ) {
    }

    public function index(): mixed
    {
        return $this->model->getList();
    }

    public function store(CompanyConfigRequest $request): mixed
    {
        $data = $request->validated();
        $data['status'] = (int) ($data['status'] ?? 1);
        $data['remark'] = (string) ($data['remark'] ?? '');
        $data['value'] = (string) ($data['value'] ?? '');
        $data['creator_id'] = auth()->id() ?? 0;
        $data['created_at'] = time();
        $data['updated_at'] = time();
        $data['deleted_at'] = 0;

        return $this->model->storeBy($data);
    }

    public function show(mixed $id): mixed
    {
        return $this->model->firstBy($id, columns: $this->model->getForm());
    }

    public function update(mixed $id, CompanyConfigRequest $request): mixed
    {
        $data = $request->validated();
        // 配置键创建后不允许修改
        unset($data['key']);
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

    /**
     * 小程序公开读取：返回启用中的 key => value
     */
    public function publicShow(): array
    {
        $result = [];
        $this->model->newQuery()
            ->where('status', 1)
            ->orderBy('id')
            ->get(['key', 'value'])
            ->each(function (CompanyConfig $item) use (&$result) {
                $result[(string) $item->key] = (string) ($item->value ?? '');
            });

        return $result;
    }
}

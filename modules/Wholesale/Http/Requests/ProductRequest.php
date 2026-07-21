<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'spec' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:20'],
            'category_id' => ['nullable', 'integer', 'min:0'],
            'category' => ['nullable', 'string', 'max:50'],
            'cover' => ['nullable', 'string', 'max:255'],
            'detail' => ['nullable', 'string'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'tryon_asset' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:1,2'],
            'shelf_status' => ['nullable', 'integer', 'in:1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
            'skus' => ['required', 'array', 'min:1'],
            'skus.*.id' => ['nullable', 'integer', 'min:1'],
            'skus.*.spec' => ['required', 'string', 'max:50'],
            'skus.*.stock_qty' => ['nullable', 'integer', 'min:0'],
            'skus.*.sort' => ['nullable', 'integer', 'min:0'],
            'skus.*.status' => ['nullable', 'integer', 'in:1,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '请填写产品名称',
            'skus.required' => '请至少添加一个规格',
            'skus.min' => '请至少添加一个规格',
            'skus.*.spec.required' => '请填写规格名称',
        ];
    }
}

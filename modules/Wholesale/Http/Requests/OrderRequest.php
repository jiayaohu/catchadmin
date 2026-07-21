<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mp_user_id' => ['nullable', 'integer', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:50'],
            'customer_mobile' => ['nullable', 'string', 'max:20'],
            'receiver' => ['nullable', 'string', 'max:50'],
            'receiver_mobile' => ['nullable', 'string', 'max:20'],
            'receiver_address' => ['nullable', 'string', 'max:255'],
            'remark' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku_id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => '请至少选择一件商品',
            'items.*.sku_id.required' => '请选择规格',
            'items.*.qty.min' => '数量必须为正整数',
        ];
    }
}

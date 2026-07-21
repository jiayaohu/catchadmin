<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockOutboundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'outbound_type' => ['nullable', 'integer', 'in:1,2,3,4'],
            'outbound_at' => ['nullable', 'integer'],
            'remark' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku_id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => '请添加出库明细',
            'items.*.sku_id.required' => '请选择规格',
            'items.*.qty.required' => '请填写数量',
            'items.*.qty.min' => '数量必须为正整数',
        ];
    }
}

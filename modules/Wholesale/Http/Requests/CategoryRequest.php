<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('category') ?? $this->route('id');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ws_categories', 'name')
                    ->where(fn ($q) => $q->where('deleted_at', 0))
                    ->ignore($id),
            ],
            'sort' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '请填写分类名称',
            'name.unique' => '分类名称已存在',
        ];
    }
}

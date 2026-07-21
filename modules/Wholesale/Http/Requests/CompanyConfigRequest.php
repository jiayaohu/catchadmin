<?php

declare(strict_types=1);

namespace Modules\Wholesale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('company') ?? $this->route('id');

        return [
            'name' => ['required', 'string', 'max:100'],
            'key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-zA-Z][a-zA-Z0-9_]*$/',
                Rule::unique('ws_company_config', 'key')
                    ->where(fn ($q) => $q->where('deleted_at', 0))
                    ->ignore($id),
            ],
            'value' => ['nullable', 'string'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', 'in:1,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '请填写配置名称',
            'key.required' => '请填写配置键',
            'key.regex' => '配置键需以字母开头，仅含字母数字下划线',
            'key.unique' => '配置键已存在',
        ];
    }
}

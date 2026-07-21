<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class CompanyConfig extends Model
{
    protected $table = 'ws_company_config';

    protected $fillable = [
        'id',
        'name',
        'key',
        'value',
        'remark',
        'status',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'name',
        'key',
        'value',
        'remark',
        'status',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'name',
        'key',
        'value',
        'remark',
        'status',
    ];

    public array $searchable = [
        'name' => 'like',
        'key' => 'like',
        'status' => '=',
    ];

    protected $appends = ['status_text'];

    public function statusText(): Attribute
    {
        return Attribute::make(
            get: fn () => ((int) $this->status === 1) ? '启用' : '禁用'
        );
    }
}

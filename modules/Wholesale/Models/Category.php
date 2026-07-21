<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Category extends Model
{
    protected $table = 'ws_categories';

    protected $fillable = [
        'id',
        'name',
        'image',
        'sort',
        'status',
        'remark',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'name',
        'image',
        'sort',
        'status',
        'remark',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'name',
        'image',
        'sort',
        'status',
        'remark',
    ];

    public array $searchable = [
        'name' => 'like',
        'status' => '=',
    ];

    protected $appends = ['status_text'];

    public function statusText(): Attribute
    {
        return Attribute::make(
            get: fn () => ((int) $this->status === 1) ? '启用' : '禁用'
        );
    }

    public function image(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? (str_starts_with((string) $value, 'http') ? $value : url($value)) : '',
            set: fn ($value) => function_exists('remove_app_url') ? remove_app_url($value) : $value
        );
    }
}

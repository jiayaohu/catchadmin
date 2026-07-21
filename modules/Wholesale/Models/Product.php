<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\ShelfStatus;

class Product extends Model
{
    protected $table = 'ws_products';

    protected $fillable = [
        'id',
        'name',
        'code',
        'barcode',
        'spec',
        'unit',
        'category_id',
        'category',
        'cover',
        'detail',
        'wholesale_price',
        'stock_qty',
        'min_stock',
        'tryon_asset',
        'status',
        'shelf_status',
        'remark',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'name',
        'code',
        'barcode',
        'spec',
        'unit',
        'category_id',
        'category',
        'cover',
        'wholesale_price',
        'stock_qty',
        'min_stock',
        'tryon_asset',
        'status',
        'shelf_status',
        'remark',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'name',
        'code',
        'barcode',
        'spec',
        'unit',
        'category_id',
        'category',
        'cover',
        'detail',
        'wholesale_price',
        'stock_qty',
        'min_stock',
        'tryon_asset',
        'status',
        'shelf_status',
        'remark',
    ];

    public array $searchable = [
        'name' => 'like',
        'code' => 'like',
        'category_id' => '=',
        'category' => '=',
        'status' => '=',
        'shelf_status' => '=',
    ];

    protected $appends = ['status_text', 'shelf_status_text'];

    public function skus(): HasMany
    {
        return $this->hasMany(ProductSku::class, 'product_id', 'id')->orderBy('sort')->orderBy('id');
    }

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function statusText(): Attribute
    {
        return Attribute::make(
            get: fn () => ProductStatus::tryFrom((int) $this->status)?->name() ?? ''
        );
    }

    public function shelfStatusText(): Attribute
    {
        return Attribute::make(
            get: fn () => ShelfStatus::tryFrom((int) $this->shelf_status)?->name() ?? ''
        );
    }

    public function cover(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? (str_starts_with((string) $value, 'http') ? $value : url($value)) : '',
            set: fn ($value) => function_exists('remove_app_url') ? remove_app_url($value) : $value
        );
    }

    public function tryonAsset(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? (str_starts_with((string) $value, 'http') ? $value : url($value)) : '',
            set: fn ($value) => function_exists('remove_app_url') ? remove_app_url($value) : $value
        );
    }
}

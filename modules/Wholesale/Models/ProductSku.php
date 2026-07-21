<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSku extends Model
{
    protected $table = 'ws_product_skus';

    protected $fillable = [
        'id',
        'product_id',
        'spec',
        'sku_code',
        'barcode',
        'stock_qty',
        'status',
        'sort',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'product_id',
        'spec',
        'sku_code',
        'barcode',
        'stock_qty',
        'status',
        'sort',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'product_id',
        'spec',
        'sku_code',
        'barcode',
        'stock_qty',
        'status',
        'sort',
    ];

    public array $searchable = [
        'product_id' => '=',
        'spec' => 'like',
        'barcode' => 'like',
        'status' => '=',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}

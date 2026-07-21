<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'ws_order_items';

    protected $fillable = [
        'id',
        'order_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'unit',
        'price',
        'qty',
        'amount',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'order_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'unit',
        'price',
        'qty',
        'amount',
    ];

    protected array $form = [
        'order_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'unit',
        'price',
        'qty',
        'amount',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function sku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class, 'sku_id', 'id');
    }
}

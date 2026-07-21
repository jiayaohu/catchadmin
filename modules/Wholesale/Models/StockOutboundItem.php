<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOutboundItem extends Model
{
    protected $table = 'ws_stock_outbound_items';

    protected $fillable = [
        'id',
        'outbound_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'qty',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'outbound_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'qty',
    ];

    protected array $form = [
        'outbound_id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'qty',
    ];

    public function outbound(): BelongsTo
    {
        return $this->belongsTo(StockOutbound::class, 'outbound_id', 'id');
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

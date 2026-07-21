<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockInbound extends Model
{
    protected $table = 'ws_stock_inbounds';

    protected $fillable = [
        'id',
        'inbound_no',
        'inbound_at',
        'remark',
        'total_qty',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'inbound_no',
        'inbound_at',
        'remark',
        'total_qty',
        'creator_id',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'inbound_at',
        'remark',
    ];

    public array $searchable = [
        'inbound_no' => 'like',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StockInboundItem::class, 'inbound_id', 'id');
    }
}

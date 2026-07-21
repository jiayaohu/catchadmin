<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Wholesale\Enums\OutboundSource;
use Modules\Wholesale\Enums\OutboundType;

class StockOutbound extends Model
{
    protected $table = 'ws_stock_outbounds';

    protected $fillable = [
        'id',
        'outbound_no',
        'source',
        'outbound_type',
        'outbound_at',
        'remark',
        'total_qty',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'outbound_no',
        'source',
        'outbound_type',
        'outbound_at',
        'remark',
        'total_qty',
        'creator_id',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'source',
        'outbound_type',
        'outbound_at',
        'remark',
    ];

    public array $searchable = [
        'outbound_no' => 'like',
        'source' => '=',
        'outbound_type' => '=',
    ];

    protected $appends = ['source_text', 'outbound_type_text'];

    public function sourceText(): Attribute
    {
        return Attribute::make(
            get: fn () => OutboundSource::tryFrom((int) $this->source)?->name() ?? ''
        );
    }

    public function outboundTypeText(): Attribute
    {
        return Attribute::make(
            get: fn () => OutboundType::tryFrom((int) $this->outbound_type)?->name() ?? ''
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOutboundItem::class, 'outbound_id', 'id');
    }
}

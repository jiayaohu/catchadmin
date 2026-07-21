<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Wholesale\Enums\OrderSource;
use Modules\Wholesale\Enums\OrderStatus;

class Order extends Model
{
    protected $table = 'ws_orders';

    protected $fillable = [
        'id',
        'order_no',
        'source',
        'status',
        'mp_user_id',
        'customer_name',
        'customer_mobile',
        'receiver',
        'receiver_mobile',
        'receiver_address',
        'total_amount',
        'total_qty',
        'remark',
        'express_company',
        'express_no',
        'confirmed_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'order_no',
        'source',
        'status',
        'mp_user_id',
        'customer_name',
        'customer_mobile',
        'receiver',
        'receiver_mobile',
        'receiver_address',
        'total_amount',
        'total_qty',
        'remark',
        'express_company',
        'express_no',
        'confirmed_at',
        'shipped_at',
        'created_at',
        'updated_at',
    ];

    protected array $form = [
        'source',
        'mp_user_id',
        'customer_name',
        'customer_mobile',
        'receiver',
        'receiver_mobile',
        'receiver_address',
        'remark',
        'express_company',
        'express_no',
    ];

    public array $searchable = [
        'order_no' => 'like',
        'customer_name' => 'like',
        'customer_mobile' => 'like',
        'status' => '=',
        'source' => '=',
    ];

    protected $appends = ['status_text', 'source_text'];

    public function statusText(): Attribute
    {
        return Attribute::make(
            get: fn () => OrderStatus::tryFrom((int) $this->status)?->name() ?? ''
        );
    }

    public function sourceText(): Attribute
    {
        return Attribute::make(
            get: fn () => OrderSource::tryFrom((int) $this->source)?->name() ?? ''
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function mpUser(): BelongsTo
    {
        return $this->belongsTo(MpUser::class, 'mp_user_id', 'id');
    }
}

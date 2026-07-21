<?php

declare(strict_types=1);

namespace Modules\Wholesale\Models;

use Catch\Base\CatchModel as Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Enums\StockLogType;

class StockLog extends Model
{
    protected $table = 'ws_stock_logs';

    protected $fillable = [
        'id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'type',
        'source',
        'change_qty',
        'before_qty',
        'after_qty',
        'ref_no',
        'remark',
        'creator_id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected array $fields = [
        'id',
        'product_id',
        'sku_id',
        'product_name',
        'spec',
        'barcode',
        'type',
        'source',
        'change_qty',
        'before_qty',
        'after_qty',
        'ref_no',
        'remark',
        'creator_id',
        'created_at',
    ];

    protected array $form = [];

    public array $searchable = [
        'product_name' => 'like',
        'spec' => 'like',
        'barcode' => 'like',
        'type' => '=',
        'source' => '=',
        'ref_no' => 'like',
        'product_id' => '=',
        'sku_id' => '=',
    ];

    protected $appends = ['type_text', 'source_text', 'ref_text'];

    public function typeText(): Attribute
    {
        return Attribute::make(
            get: fn () => StockLogType::tryFrom((int) $this->type)?->name() ?? ''
        );
    }

    public function sourceText(): Attribute
    {
        return Attribute::make(
            get: fn () => StockLogSource::tryFrom((int) $this->source)?->name() ?? ''
        );
    }

    /**
     * 列表展示用：订货显示真实单号，管理台操作显示可读说明
     */
    public function refText(): Attribute
    {
        return Attribute::make(
            get: function () {
                $source = StockLogSource::tryFrom((int) $this->source);
                $refNo = trim((string) $this->ref_no);

                return match ($source) {
                    StockLogSource::OrderShip => $refNo !== '' ? $refNo : '-',
                    StockLogSource::ManualOut, StockLogSource::ScanOut => '管理台操作出库',
                    StockLogSource::ManualIn => '管理台操作入库',
                    StockLogSource::Init => '初始建档',
                    default => $refNo !== '' ? $refNo : '-',
                };
            }
        );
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

<?php

declare(strict_types=1);

namespace Modules\Wholesale\Services;

use Catch\Exceptions\FailedException;
use Illuminate\Support\Facades\DB;
use Modules\Wholesale\Enums\OutboundSource;
use Modules\Wholesale\Enums\OutboundType;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Models\Product;
use Modules\Wholesale\Models\ProductSku;
use Modules\Wholesale\Models\StockInbound;
use Modules\Wholesale\Models\StockInboundItem;
use Modules\Wholesale\Models\StockOutbound;
use Modules\Wholesale\Models\StockOutboundItem;

class StockBillService
{
    public function __construct(
        protected readonly StockService $stockService,
    ) {
    }

    public function createInbound(array $data): StockInbound
    {
        $items = $data['items'] ?? [];
        if (! is_array($items) || count($items) < 1) {
            throw new FailedException('请至少添加一条入库明细');
        }

        return DB::transaction(function () use ($data, $items) {
            $normalized = $this->normalizeItems($items, true);
            $inboundNo = 'IN' . date('YmdHis') . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $inboundAt = (int) ($data['inbound_at'] ?? time());
            if ($inboundAt <= 0) {
                $inboundAt = time();
            }

            /** @var StockInbound $inbound */
            $inbound = StockInbound::query()->create([
                'inbound_no' => $inboundNo,
                'inbound_at' => $inboundAt,
                'remark' => (string) ($data['remark'] ?? ''),
                'total_qty' => $normalized['total_qty'],
                'creator_id' => auth()->id() ?? 0,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);

            $billRemark = trim((string) ($data['remark'] ?? ''));

            foreach ($normalized['items'] as $item) {
                StockInboundItem::query()->create([
                    'inbound_id' => $inbound->id,
                    'product_id' => $item['product_id'],
                    'sku_id' => $item['sku_id'],
                    'product_name' => $item['product_name'],
                    'spec' => $item['spec'],
                    'barcode' => $item['barcode'],
                    'qty' => $item['qty'],
                    'creator_id' => auth()->id() ?? 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                    'deleted_at' => 0,
                ]);

                $this->stockService->increase(
                    $item['sku_id'],
                    $item['qty'],
                    StockLogSource::ManualIn,
                    $inboundNo,
                    $billRemark
                );
            }

            return $inbound->load('items');
        });
    }

    public function createOutbound(array $data, OutboundSource $source = OutboundSource::Manual): StockOutbound
    {
        $items = $data['items'] ?? [];
        if (! is_array($items) || count($items) < 1) {
            throw new FailedException('请至少添加一条出库明细');
        }

        return DB::transaction(function () use ($data, $items, $source) {
            $normalized = $this->normalizeItems($items, true);
            $outboundNo = 'OUT' . date('YmdHis') . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $outboundAt = (int) ($data['outbound_at'] ?? time());
            if ($outboundAt <= 0) {
                $outboundAt = time();
            }
            $outboundType = (int) ($data['outbound_type'] ?? OutboundType::Sale->value());
            $logSource = $source === OutboundSource::Scan
                ? StockLogSource::ScanOut
                : StockLogSource::ManualOut;

            /** @var StockOutbound $outbound */
            $outbound = StockOutbound::query()->create([
                'outbound_no' => $outboundNo,
                'source' => $source->value(),
                'outbound_type' => $outboundType,
                'outbound_at' => $outboundAt,
                'remark' => (string) ($data['remark'] ?? ''),
                'total_qty' => $normalized['total_qty'],
                'creator_id' => auth()->id() ?? 0,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);

            $billRemark = trim((string) ($data['remark'] ?? ''));

            foreach ($normalized['items'] as $item) {
                StockOutboundItem::query()->create([
                    'outbound_id' => $outbound->id,
                    'product_id' => $item['product_id'],
                    'sku_id' => $item['sku_id'],
                    'product_name' => $item['product_name'],
                    'spec' => $item['spec'],
                    'barcode' => $item['barcode'],
                    'qty' => $item['qty'],
                    'creator_id' => auth()->id() ?? 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                    'deleted_at' => 0,
                ]);

                $this->stockService->decrease(
                    $item['sku_id'],
                    $item['qty'],
                    $logSource,
                    $outboundNo,
                    $billRemark
                );
            }

            return $outbound->load('items');
        });
    }

    /**
     * 扫码出库：一单一规格
     */
    public function scanOutbound(string $barcode, int $qty, int $outboundType = 1, string $remark = ''): StockOutbound
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            throw new FailedException('请扫描条码');
        }
        if ($qty < 1) {
            throw new FailedException('扣减数量必须为正整数');
        }

        /** @var ProductSku|null $sku */
        $sku = ProductSku::query()->where('barcode', $barcode)->first();
        if (! $sku) {
            throw new FailedException('未匹配到规格，请检查条码');
        }

        return $this->createOutbound([
            'outbound_type' => $outboundType,
            'remark' => $remark,
            'items' => [
                [
                    'sku_id' => $sku->id,
                    'qty' => $qty,
                ],
            ],
        ], OutboundSource::Scan);
    }

    protected function normalizeItems(array $items, bool $requireEnabled): array
    {
        $result = [];
        $totalQty = 0;

        foreach ($items as $row) {
            $skuId = (int) ($row['sku_id'] ?? 0);
            $qty = (int) ($row['qty'] ?? 0);
            if ($skuId < 1 || $qty < 1) {
                throw new FailedException('明细规格与数量不合法');
            }

            /** @var ProductSku|null $sku */
            $sku = ProductSku::query()->find($skuId);
            if (! $sku) {
                throw new FailedException('规格不存在');
            }

            /** @var Product|null $product */
            $product = Product::query()->find($sku->product_id);
            if (! $product) {
                throw new FailedException('商品不存在');
            }
            if ($requireEnabled && (int) $product->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用商品不可出入库：' . $product->name);
            }
            if ($requireEnabled && (int) $sku->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用规格不可出入库：' . $product->name . '/' . $sku->spec);
            }

            $totalQty += $qty;
            $result[] = [
                'product_id' => $product->id,
                'sku_id' => $sku->id,
                'product_name' => $product->name,
                'spec' => $sku->spec,
                'barcode' => $sku->barcode,
                'qty' => $qty,
            ];
        }

        return [
            'items' => $result,
            'total_qty' => $totalQty,
        ];
    }
}

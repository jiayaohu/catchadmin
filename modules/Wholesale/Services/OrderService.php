<?php

declare(strict_types=1);

namespace Modules\Wholesale\Services;

use Catch\Exceptions\FailedException;
use Illuminate\Support\Facades\DB;
use Modules\Wholesale\Enums\OrderSource;
use Modules\Wholesale\Enums\OrderStatus;
use Modules\Wholesale\Enums\ProductStatus;
use Modules\Wholesale\Enums\StockLogSource;
use Modules\Wholesale\Models\MpUser;
use Modules\Wholesale\Models\Order;
use Modules\Wholesale\Models\OrderItem;
use Modules\Wholesale\Models\Product;
use Modules\Wholesale\Models\ProductSku;

class OrderService
{
    public function __construct(
        protected readonly StockService $stockService,
    ) {
    }

    /**
     * 手工建单
     */
    public function createManual(array $data): Order
    {
        $items = $data['items'] ?? [];
        if (! is_array($items) || count($items) < 1) {
            throw new FailedException('请至少选择一件商品');
        }

        return DB::transaction(function () use ($data, $items) {
            $mpUserId = (int) ($data['mp_user_id'] ?? 0);
            $customerName = (string) ($data['customer_name'] ?? '');
            $customerMobile = (string) ($data['customer_mobile'] ?? '');

            if ($mpUserId > 0) {
                $user = MpUser::query()->find($mpUserId);
                if (! $user) {
                    throw new FailedException('客户不存在');
                }
                if ($customerName === '') {
                    $customerName = $user->contact_name ?: $user->nickname;
                }
                if ($customerMobile === '') {
                    $customerMobile = $user->mobile;
                }
            }

            $normalized = $this->normalizeItems($items);
            $orderNo = $this->generateOrderNo();

            /** @var Order $order */
            $order = Order::query()->create([
                'order_no' => $orderNo,
                'source' => OrderSource::Manual->value(),
                'status' => OrderStatus::PendingPayment->value(),
                'mp_user_id' => $mpUserId,
                'customer_name' => $customerName,
                'customer_mobile' => $customerMobile,
                'receiver' => (string) ($data['receiver'] ?? ''),
                'receiver_mobile' => (string) ($data['receiver_mobile'] ?? ''),
                'receiver_address' => (string) ($data['receiver_address'] ?? ''),
                'total_amount' => $normalized['total_amount'],
                'total_qty' => $normalized['total_qty'],
                'remark' => (string) ($data['remark'] ?? ''),
                'creator_id' => auth()->id() ?? 0,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);

            foreach ($normalized['items'] as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'sku_id' => $item['sku_id'],
                    'product_name' => $item['product_name'],
                    'spec' => $item['spec'],
                    'barcode' => $item['barcode'],
                    'unit' => $item['unit'],
                    'price' => $item['price'],
                    'qty' => $item['qty'],
                    'amount' => $item['amount'],
                    'creator_id' => auth()->id() ?? 0,
                    'created_at' => time(),
                    'updated_at' => time(),
                    'deleted_at' => 0,
                ]);
            }

            return $order->load('items');
        });
    }

    public function confirmPayment(int $orderId): Order
    {
        /** @var Order|null $order */
        $order = Order::query()->find($orderId);
        if (! $order) {
            throw new FailedException('订货单不存在');
        }
        if ((int) $order->status !== OrderStatus::PendingPayment->value()) {
            throw new FailedException('仅待确认转款的订单可确认转款');
        }

        $order->status = OrderStatus::Confirmed->value();
        $order->confirmed_at = time();
        $order->updated_at = time();
        $order->save();

        return $order->refresh();
    }

    public function ship(int $orderId, string $expressCompany, string $expressNo): Order
    {
        return DB::transaction(function () use ($orderId, $expressCompany, $expressNo) {
            /** @var Order|null $order */
            $order = Order::query()->lockForUpdate()->find($orderId);
            if (! $order) {
                throw new FailedException('订货单不存在');
            }
            if ((int) $order->status !== OrderStatus::Confirmed->value()) {
                throw new FailedException('仅已确认待发货的订单可发货');
            }
            if ($expressCompany === '' || $expressNo === '') {
                throw new FailedException('请填写快递公司与运单号');
            }

            $items = OrderItem::query()->where('order_id', $order->id)->get();
            if ($items->isEmpty()) {
                throw new FailedException('订货单无商品明细');
            }

            foreach ($items as $item) {
                $skuId = (int) $item->sku_id;
                if ($skuId < 1) {
                    throw new FailedException('订货明细缺少规格，无法发货');
                }
                $this->stockService->decrease(
                    $skuId,
                    (int) $item->qty,
                    StockLogSource::OrderShip,
                    $order->order_no,
                    ''
                );
            }

            $order->status = OrderStatus::Shipped->value();
            $order->express_company = $expressCompany;
            $order->express_no = $expressNo;
            $order->shipped_at = time();
            $order->updated_at = time();
            $order->save();

            return $order->load('items');
        });
    }

    public function complete(int $orderId): Order
    {
        /** @var Order|null $order */
        $order = Order::query()->find($orderId);
        if (! $order) {
            throw new FailedException('订货单不存在');
        }
        if ((int) $order->status !== OrderStatus::Shipped->value()) {
            throw new FailedException('仅已发货订单可完成');
        }

        $order->status = OrderStatus::Completed->value();
        $order->completed_at = time();
        $order->updated_at = time();
        $order->save();

        return $order->refresh();
    }

    public function cancel(int $orderId): Order
    {
        /** @var Order|null $order */
        $order = Order::query()->find($orderId);
        if (! $order) {
            throw new FailedException('订货单不存在');
        }
        $status = (int) $order->status;
        if (! in_array($status, [OrderStatus::PendingPayment->value(), OrderStatus::Confirmed->value()], true)) {
            throw new FailedException('仅待确认/已确认订单可取消');
        }

        $order->status = OrderStatus::Cancelled->value();
        $order->cancelled_at = time();
        $order->updated_at = time();
        $order->save();

        return $order->refresh();
    }

    protected function normalizeItems(array $items): array
    {
        $result = [];
        $totalQty = 0;
        $totalAmount = 0.0;

        foreach ($items as $row) {
            $skuId = (int) ($row['sku_id'] ?? 0);
            $qty = (int) ($row['qty'] ?? 0);
            if ($skuId < 1 || $qty < 1) {
                throw new FailedException('商品规格与数量不合法');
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
            if ((int) $product->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用商品不可下单：' . $product->name);
            }
            if ((int) $sku->status !== ProductStatus::Enabled->value()) {
                throw new FailedException('停用规格不可下单：' . $product->name . '/' . $sku->spec);
            }

            $price = isset($row['price']) ? (float) $row['price'] : (float) $product->wholesale_price;
            $amount = round($price * $qty, 2);
            $totalQty += $qty;
            $totalAmount += $amount;

            $result[] = [
                'product_id' => $product->id,
                'sku_id' => $sku->id,
                'product_name' => $product->name,
                'spec' => $sku->spec,
                'barcode' => $sku->barcode,
                'unit' => $product->unit,
                'price' => $price,
                'qty' => $qty,
                'amount' => $amount,
            ];
        }

        return [
            'items' => $result,
            'total_qty' => $totalQty,
            'total_amount' => round($totalAmount, 2),
        ];
    }

    public function generateOrderNo(): string
    {
        return 'O' . date('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }
}

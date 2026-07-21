<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ws_product_skus')) {
            Schema::create('ws_product_skus', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->comment('商品ID');
                $table->string('spec', 50)->default('')->comment('规格名');
                $table->string('sku_code', 64)->default('')->comment('SKU编码');
                $table->string('barcode', 64)->comment('条码');
                $table->unsignedInteger('stock_qty')->default(0)->comment('当前库存');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态:1启用2停用');
                $table->unsignedInteger('sort')->default(0)->comment('排序');
                $table->creatorId();
                $table->createdAt();
                $table->updatedAt();
                $table->deletedAt();

                $table->unique('barcode', 'uk_ws_product_skus_barcode');
                $table->index('product_id', 'idx_ws_product_skus_product');
                $table->index('status', 'idx_ws_product_skus_status');
                $table->engine = 'InnoDB';
                $table->comment('商品规格SKU');
            });
        }

        if (Schema::hasTable('ws_products')) {
            // 先回填空编码，再加唯一索引
            $emptyCodes = DB::table('ws_products')->where('deleted_at', 0)->where('code', '')->get();
            foreach ($emptyCodes as $product) {
                $code = trim((string) ($product->barcode ?? ''));
                if ($code === '') {
                    $code = 'P' . date('Ymd') . str_pad((string) $product->id, 4, '0', STR_PAD_LEFT);
                }
                DB::table('ws_products')->where('id', $product->id)->update([
                    'code' => $code,
                    'updated_at' => time(),
                ]);
            }

            Schema::table('ws_products', function (Blueprint $table) {
                try {
                    $table->dropUnique('uk_ws_products_barcode');
                } catch (Throwable) {
                }
            });

            if (! $this->hasIndex('ws_products', 'uk_ws_products_code')) {
                Schema::table('ws_products', function (Blueprint $table) {
                    $table->unique('code', 'uk_ws_products_code');
                });
            }
        }

        $this->addSkuColumns('ws_stock_inbound_items');
        $this->addSkuColumns('ws_stock_outbound_items');
        $this->addSkuColumns('ws_stock_logs');
        $this->addSkuColumns('ws_order_items');

        $this->migrateExistingProducts();
    }

    public function down(): void
    {
        foreach (['ws_order_items', 'ws_stock_logs', 'ws_stock_outbound_items', 'ws_stock_inbound_items'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'sku_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn(['sku_id', 'spec']);
                });
            }
        }

        Schema::dropIfExists('ws_product_skus');
    }

    protected function addSkuColumns(string $table): void
    {
        if (! Schema::hasTable($table) || Schema::hasColumn($table, 'sku_id')) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) {
            $blueprint->unsignedBigInteger('sku_id')->default(0)->after('product_id')->comment('SKU ID');
            $blueprint->string('spec', 50)->default('')->after('product_name')->comment('规格快照');
            $blueprint->index('sku_id');
        });
    }

    protected function hasIndex(string $table, string $indexName): bool
    {
        $db = Schema::getConnection()->getDatabaseName();
        $row = DB::selectOne(
            'SELECT COUNT(1) AS c FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$db, $table, $indexName]
        );

        return ((int) ($row->c ?? 0)) > 0;
    }

    protected function migrateExistingProducts(): void
    {
        if (! Schema::hasTable('ws_products') || ! Schema::hasTable('ws_product_skus')) {
            return;
        }

        $products = DB::table('ws_products')->where('deleted_at', 0)->get();
        foreach ($products as $product) {
            $exists = DB::table('ws_product_skus')
                ->where('product_id', $product->id)
                ->where('deleted_at', 0)
                ->exists();
            if ($exists) {
                continue;
            }

            $code = trim((string) ($product->code ?? ''));
            $barcode = trim((string) ($product->barcode ?? ''));
            if ($barcode === '') {
                $barcode = 'WS' . date('Ymd') . str_pad((string) $product->id, 4, '0', STR_PAD_LEFT);
            }

            $spec = trim((string) ($product->spec ?? ''));
            if ($spec === '') {
                $spec = '默认';
            }

            $skuId = DB::table('ws_product_skus')->insertGetId([
                'product_id' => $product->id,
                'spec' => $spec,
                'sku_code' => ($code !== '' ? $code : 'P' . $product->id) . '-' . $spec,
                'barcode' => $barcode,
                'stock_qty' => (int) ($product->stock_qty ?? 0),
                'status' => 1,
                'sort' => 10,
                'creator_id' => (int) ($product->creator_id ?? 0),
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);

            foreach (['ws_stock_inbound_items', 'ws_stock_outbound_items', 'ws_stock_logs', 'ws_order_items'] as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sku_id')) {
                    continue;
                }
                DB::table($table)
                    ->where('product_id', $product->id)
                    ->where('sku_id', 0)
                    ->update([
                        'sku_id' => $skuId,
                        'spec' => $spec,
                    ]);
            }
        }
    }
};

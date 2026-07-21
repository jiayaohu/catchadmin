<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_order_items')) {
            return;
        }

        Schema::create('ws_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->comment('订货单ID');
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->string('product_name', 120)->default('')->comment('商品名称快照');
            $table->string('barcode', 64)->default('')->comment('条码快照');
            $table->string('unit', 20)->default('')->comment('单位');
            $table->decimal('price', 10, 2)->default(0)->comment('单价');
            $table->unsignedInteger('qty')->default(1)->comment('数量');
            $table->decimal('amount', 12, 2)->default(0)->comment('小计');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('order_id', 'idx_ws_order_items_order');
            $table->index('product_id', 'idx_ws_order_items_product');
            $table->engine = 'InnoDB';
            $table->comment('订货单明细');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_order_items');
    }
};

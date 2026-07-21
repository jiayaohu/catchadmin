<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_stock_outbound_items')) {
            return;
        }

        Schema::create('ws_stock_outbound_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('outbound_id')->comment('出库单ID');
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->string('product_name', 120)->default('')->comment('商品名称');
            $table->string('barcode', 64)->default('')->comment('条码');
            $table->unsignedInteger('qty')->default(1)->comment('数量');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('outbound_id', 'idx_ws_outbound_items_outbound');
            $table->index('product_id', 'idx_ws_outbound_items_product');
            $table->engine = 'InnoDB';
            $table->comment('出库单明细');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_stock_outbound_items');
    }
};

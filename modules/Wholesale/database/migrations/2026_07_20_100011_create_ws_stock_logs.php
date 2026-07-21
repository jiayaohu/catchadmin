<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_stock_logs')) {
            return;
        }

        Schema::create('ws_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->string('product_name', 120)->default('')->comment('商品名称');
            $table->string('barcode', 64)->default('')->comment('条码');
            $table->unsignedTinyInteger('type')->comment('类型:1入库2出库');
            $table->unsignedTinyInteger('source')->comment('来源');
            $table->integer('change_qty')->default(0)->comment('变动数量(入库正/出库负)');
            $table->unsignedInteger('before_qty')->default(0)->comment('变动前');
            $table->unsignedInteger('after_qty')->default(0)->comment('变动后');
            $table->string('ref_no', 32)->default('')->comment('关联单号');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('product_id', 'idx_ws_stock_logs_product');
            $table->index('type', 'idx_ws_stock_logs_type');
            $table->index('source', 'idx_ws_stock_logs_source');
            $table->index('ref_no', 'idx_ws_stock_logs_ref');
            $table->index('created_at', 'idx_ws_stock_logs_created');
            $table->engine = 'InnoDB';
            $table->comment('库存流水');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_stock_logs');
    }
};

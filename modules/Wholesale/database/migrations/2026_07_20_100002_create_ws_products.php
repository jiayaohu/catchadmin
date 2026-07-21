<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_products')) {
            return;
        }

        Schema::create('ws_products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->comment('产品名称');
            $table->string('code', 64)->default('')->comment('产品编码');
            $table->string('barcode', 64)->comment('条码');
            $table->string('spec', 100)->default('')->comment('规格/型号');
            $table->string('unit', 20)->default('个')->comment('单位');
            $table->string('category', 50)->default('')->comment('分类');
            $table->string('cover', 255)->default('')->comment('主图');
            $table->text('detail')->nullable()->comment('详情');
            $table->decimal('wholesale_price', 10, 2)->default(0)->comment('批发价');
            $table->unsignedInteger('stock_qty')->default(0)->comment('当前库存');
            $table->unsignedInteger('min_stock')->default(0)->comment('最低库存预警');
            $table->string('tryon_asset', 255)->default('')->comment('3D试戴素材');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态:1启用2停用');
            $table->unsignedTinyInteger('shelf_status')->default(2)->comment('上架:1上架2下架');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->unique('barcode', 'uk_ws_products_barcode');
            $table->index('name', 'idx_ws_products_name');
            $table->index('status', 'idx_ws_products_status');
            $table->index('shelf_status', 'idx_ws_products_shelf');
            $table->engine = 'InnoDB';
            $table->comment('商品/穿戴甲');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_products');
    }
};

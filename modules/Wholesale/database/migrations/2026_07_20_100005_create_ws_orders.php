<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_orders')) {
            return;
        }

        Schema::create('ws_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 32)->comment('订货单号');
            $table->unsignedTinyInteger('source')->default(1)->comment('来源:1线上2手工');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态');
            $table->unsignedBigInteger('mp_user_id')->default(0)->comment('客户ID');
            $table->string('customer_name', 50)->default('')->comment('客户名称');
            $table->string('customer_mobile', 20)->default('')->comment('客户手机');
            $table->string('receiver', 50)->default('')->comment('收货人');
            $table->string('receiver_mobile', 20)->default('')->comment('收货电话');
            $table->string('receiver_address', 255)->default('')->comment('收货地址快照');
            $table->decimal('total_amount', 12, 2)->default(0)->comment('合计金额');
            $table->unsignedInteger('total_qty')->default(0)->comment('合计数量');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->string('express_company', 50)->default('')->comment('快递公司');
            $table->string('express_no', 64)->default('')->comment('运单号');
            $table->unsignedInteger('confirmed_at')->default(0)->comment('确认转款时间');
            $table->unsignedInteger('shipped_at')->default(0)->comment('发货时间');
            $table->unsignedInteger('completed_at')->default(0)->comment('完成时间');
            $table->unsignedInteger('cancelled_at')->default(0)->comment('取消时间');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->unique('order_no', 'uk_ws_orders_no');
            $table->index('status', 'idx_ws_orders_status');
            $table->index('mp_user_id', 'idx_ws_orders_user');
            $table->index('source', 'idx_ws_orders_source');
            $table->engine = 'InnoDB';
            $table->comment('订货单');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_orders');
    }
};

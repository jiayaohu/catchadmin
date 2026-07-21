<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_stock_outbounds')) {
            return;
        }

        Schema::create('ws_stock_outbounds', function (Blueprint $table) {
            $table->id();
            $table->string('outbound_no', 32)->comment('出库单号');
            $table->unsignedTinyInteger('source')->default(1)->comment('来源:1人工2扫码');
            $table->unsignedTinyInteger('outbound_type')->default(1)->comment('类型:销售/领用/报损/其他');
            $table->unsignedInteger('outbound_at')->default(0)->comment('出库时间');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->unsignedInteger('total_qty')->default(0)->comment('合计数量');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->unique('outbound_no', 'uk_ws_stock_outbounds_no');
            $table->index('source', 'idx_ws_stock_outbounds_source');
            $table->engine = 'InnoDB';
            $table->comment('出库单');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_stock_outbounds');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_stock_inbounds')) {
            return;
        }

        Schema::create('ws_stock_inbounds', function (Blueprint $table) {
            $table->id();
            $table->string('inbound_no', 32)->comment('入库单号');
            $table->unsignedInteger('inbound_at')->default(0)->comment('入库时间');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->unsignedInteger('total_qty')->default(0)->comment('合计数量');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->unique('inbound_no', 'uk_ws_stock_inbounds_no');
            $table->engine = 'InnoDB';
            $table->comment('入库单');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_stock_inbounds');
    }
};

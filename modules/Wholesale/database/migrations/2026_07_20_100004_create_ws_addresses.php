<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_addresses')) {
            return;
        }

        Schema::create('ws_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mp_user_id')->comment('客户ID');
            $table->string('receiver', 50)->default('')->comment('收货人');
            $table->string('mobile', 20)->default('')->comment('电话');
            $table->string('province', 50)->default('')->comment('省');
            $table->string('city', 50)->default('')->comment('市');
            $table->string('district', 50)->default('')->comment('区');
            $table->string('detail', 255)->default('')->comment('详细地址');
            $table->unsignedTinyInteger('is_default')->default(2)->comment('默认:1是2否');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('mp_user_id', 'idx_ws_addresses_user');
            $table->engine = 'InnoDB';
            $table->comment('客户收货地址');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_addresses');
    }
};

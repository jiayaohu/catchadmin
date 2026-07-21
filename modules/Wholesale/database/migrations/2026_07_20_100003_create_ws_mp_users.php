<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_mp_users')) {
            return;
        }

        Schema::create('ws_mp_users', function (Blueprint $table) {
            $table->id();
            $table->string('openid', 64)->default('')->comment('微信openid');
            $table->string('unionid', 64)->default('')->comment('微信unionid');
            $table->string('nickname', 64)->default('')->comment('微信昵称');
            $table->string('avatar', 255)->default('')->comment('头像');
            $table->string('contact_name', 50)->default('')->comment('联系人');
            $table->string('mobile', 20)->default('')->comment('手机');
            $table->string('shop_name', 100)->default('')->comment('店铺/公司');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->unsignedTinyInteger('whitelist_status')->default(1)->comment('白名单:1待审2通过3拒绝');
            $table->string('reject_reason', 255)->default('')->comment('拒绝原因');
            $table->unsignedInteger('applied_at')->default(0)->comment('申请时间');
            $table->unsignedInteger('audited_at')->default(0)->comment('审核时间');
            $table->unsignedInteger('auditor_id')->default(0)->comment('审核人');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('openid', 'idx_ws_mp_users_openid');
            $table->index('mobile', 'idx_ws_mp_users_mobile');
            $table->index('whitelist_status', 'idx_ws_mp_users_status');
            $table->engine = 'InnoDB';
            $table->comment('小程序客户');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_mp_users');
    }
};

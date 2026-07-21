<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ws_company_config')) {
            return;
        }

        Schema::create('ws_company_config', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('配置名称');
            $table->string('key', 64)->comment('配置键');
            $table->text('value')->nullable()->comment('配置内容');
            $table->string('remark', 255)->default('')->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态:1启用2禁用');
            $table->creatorId();
            $table->createdAt();
            $table->updatedAt();
            $table->deletedAt();

            $table->index('key', 'idx_ws_company_config_key');
            $table->index('status', 'idx_ws_company_config_status');
            $table->engine = 'InnoDB';
            $table->comment('通用配置(KV)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ws_company_config');
    }
};

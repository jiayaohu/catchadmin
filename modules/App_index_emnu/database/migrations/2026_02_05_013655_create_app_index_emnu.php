<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('app_index_emnu')) { return; }

        Schema::create('app_index_emnu', function (Blueprint $table) {
            $table->id()->comment('ID');
$table->string('name')->comment('菜单名称');
$table->string('logo')->comment('logo');
$table->string('desc')->comment('简介');
$table->string('link')->comment('链接地址');
$table->integer('type')->comment('类型');
$table->string('platform')->comment('平台');
$table->tinyInteger('status')->default(1)->comment('状态:1=启用,2=禁用');
$table->creatorId();
$table->createdAt();
$table->updatedAt();
$table->deletedAt();

$table->engine='InnoDB';
$table->comment('首页菜单');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('app_index_emnu');
    }
};

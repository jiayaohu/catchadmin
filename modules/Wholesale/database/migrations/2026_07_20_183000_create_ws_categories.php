<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ws_categories')) {
            Schema::create('ws_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50)->comment('分类名称');
                $table->unsignedInteger('sort')->default(0)->comment('排序，越小越靠前');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态:1启用2禁用');
                $table->string('remark', 255)->default('')->comment('备注');
                $table->creatorId();
                $table->createdAt();
                $table->updatedAt();
                $table->deletedAt();

                $table->index('status', 'idx_ws_categories_status');
                $table->index('sort', 'idx_ws_categories_sort');
                $table->engine = 'InnoDB';
                $table->comment('穿戴甲分类');
            });
        }

        if (Schema::hasTable('ws_products') && ! Schema::hasColumn('ws_products', 'category_id')) {
            Schema::table('ws_products', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->default(0)->after('unit')->comment('分类ID');
                $table->index('category_id', 'idx_ws_products_category_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ws_products') && Schema::hasColumn('ws_products', 'category_id')) {
            Schema::table('ws_products', function (Blueprint $table) {
                $table->dropIndex('idx_ws_products_category_id');
                $table->dropColumn('category_id');
            });
        }
        Schema::dropIfExists('ws_categories');
    }
};

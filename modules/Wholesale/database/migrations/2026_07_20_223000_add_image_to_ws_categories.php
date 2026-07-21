<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ws_categories')) {
            return;
        }

        if (! Schema::hasColumn('ws_categories', 'image')) {
            Schema::table('ws_categories', function (Blueprint $table) {
                $table->string('image', 255)->default('')->after('name')->comment('分类图片');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ws_categories') && Schema::hasColumn('ws_categories', 'image')) {
            Schema::table('ws_categories', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }
};

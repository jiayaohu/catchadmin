<?php

use Illuminate\Database\Seeder;
use Modules\Wholesale\Models\Category;

return new class extends Seeder
{
    public function run(): void
    {
        $defaults = ['长款', '短款', '动漫', '脚甲', '纯色', '猫眼'];

        foreach ($defaults as $index => $name) {
            if (Category::query()->where('name', $name)->exists()) {
                continue;
            }
            Category::query()->create([
                'name' => $name,
                'sort' => ($index + 1) * 10,
                'status' => 1,
                'remark' => '',
                'creator_id' => 1,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);
        }
    }
};

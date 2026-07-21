<?php

use Illuminate\Database\Seeder;
use Modules\Wholesale\Models\CompanyConfig;

return new class extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => '公司名称', 'key' => 'company_name', 'value' => '', 'remark' => '小程序主页展示'],
            ['name' => '公司地址', 'key' => 'address', 'value' => '', 'remark' => '小程序主页展示'],
            ['name' => '电话', 'key' => 'phone', 'value' => '', 'remark' => '小程序主页展示'],
            ['name' => '微信', 'key' => 'wechat', 'value' => '', 'remark' => '小程序主页展示'],
            ['name' => '简介', 'key' => 'intro', 'value' => '', 'remark' => '小程序主页展示'],
        ];

        foreach ($defaults as $item) {
            $exists = CompanyConfig::query()->where('key', $item['key'])->exists();
            if ($exists) {
                continue;
            }
            CompanyConfig::query()->create([
                'name' => $item['name'],
                'key' => $item['key'],
                'value' => $item['value'],
                'remark' => $item['remark'],
                'status' => 1,
                'creator_id' => 1,
                'created_at' => time(),
                'updated_at' => time(),
                'deleted_at' => 0,
            ]);
        }
    }
};

<?php

use Illuminate\Database\Seeder;
use Modules\Common\Support\ImportPermissions;

return new class extends Seeder
{
    public function run(): void
    {
        ImportPermissions::import($this->menus());
    }

    public function menus(): array
    {
        $actions = function (string $mark, array $extra = []): array {
            $base = [
                ['permission_name' => '列表', 'permission_mark' => $mark . '@index', 'type' => 3],
                ['permission_name' => '读取', 'permission_mark' => $mark . '@show', 'type' => 3],
                ['permission_name' => '新增', 'permission_mark' => $mark . '@store', 'type' => 3],
                ['permission_name' => '更新', 'permission_mark' => $mark . '@update', 'type' => 3],
                ['permission_name' => '删除', 'permission_mark' => $mark . '@destroy', 'type' => 3],
            ];
            foreach ($extra as $item) {
                $base[] = $item;
            }

            return array_map(function ($item) {
                return array_merge([
                    'parent_id' => 0,
                    'route' => '',
                    'icon' => '',
                    'module' => 'wholesale',
                    'component' => '',
                    'redirect' => '',
                    'keepalive' => 1,
                    'hidden' => 1,
                    'sort' => 1,
                    'active_menu' => '',
                    'creator_id' => 1,
                ], $item);
            }, $base);
        };

        $menu = function (string $name, string $route, string $mark, string $component, array $children = [], int $sort = 1): array {
            return [
                'parent_id' => 0,
                'permission_name' => $name,
                'route' => $route,
                'icon' => '',
                'module' => 'wholesale',
                'permission_mark' => $mark,
                'component' => $component,
                'redirect' => '',
                'keepalive' => 1,
                'type' => 2,
                'hidden' => 1,
                'sort' => $sort,
                'active_menu' => '',
                'creator_id' => 1,
                'children' => $children,
            ];
        };

        return [
            [
                'parent_id' => 0,
                'permission_name' => '批发业务',
                'route' => '/wholesale',
                'icon' => 'shopping-bag',
                'module' => 'wholesale',
                'permission_mark' => 'wholesale',
                'component' => '/layout/index.vue',
                'redirect' => '',
                'keepalive' => 1,
                'type' => 1,
                'hidden' => 1,
                'sort' => 10,
                'active_menu' => '',
                'creator_id' => 1,
                'children' => [
                    $menu('通用配置', 'company', 'company', '/wholesale/company/index.vue', $actions('company', [
                        ['permission_name' => '保存', 'permission_mark' => 'company@store', 'type' => 3],
                    ]), 1),
                    $menu('客户列表', 'mp-users', 'mpUsers', '/wholesale/mpUsers/index.vue', $actions('mpUsers', [
                        ['permission_name' => '白名单开关', 'permission_mark' => 'mpUsers@whitelist', 'type' => 3],
                        ['permission_name' => '通过', 'permission_mark' => 'mpUsers@approve', 'type' => 3],
                        ['permission_name' => '拒绝', 'permission_mark' => 'mpUsers@reject', 'type' => 3],
                    ]), 2),
                    $menu('客户与地址', 'addresses', 'addresses', '/wholesale/addresses/index.vue', $actions('addresses'), 3),
                    // 商品 CRUD 入口在「穿戴甲列表」，此处菜单隐藏避免重复
                    array_merge($menu('商品管理', 'products', 'products', '/wholesale/products/index.vue', $actions('products', [
                        ['permission_name' => '启用停用', 'permission_mark' => 'products@enable', 'type' => 3],
                        ['permission_name' => '上下架', 'permission_mark' => 'products@shelf', 'type' => 3],
                        ['permission_name' => '导入', 'permission_mark' => 'products@import', 'type' => 3],
                    ]), 4), ['hidden' => 2]),
                    $menu('订货单管理', 'orders', 'orders', '/wholesale/orders/index.vue', $actions('orders', [
                        ['permission_name' => '确认转款', 'permission_mark' => 'orders@confirm', 'type' => 3],
                        ['permission_name' => '发货', 'permission_mark' => 'orders@ship', 'type' => 3],
                        ['permission_name' => '完成', 'permission_mark' => 'orders@complete', 'type' => 3],
                        ['permission_name' => '取消', 'permission_mark' => 'orders@cancel', 'type' => 3],
                    ]), 5),
                ],
            ],
            [
                'parent_id' => 0,
                'permission_name' => '穿戴甲管理',
                'route' => '/wholesale-stock',
                'icon' => 'cube',
                'module' => 'wholesale',
                'permission_mark' => 'wholesaleStock',
                'component' => '/layout/index.vue',
                'redirect' => '',
                'keepalive' => 1,
                'type' => 1,
                'hidden' => 1,
                'sort' => 11,
                'active_menu' => '',
                'creator_id' => 1,
                'children' => [
                    $menu('分类', 'categories', 'categories', '/wholesale/categories/index.vue', $actions('categories'), 0),
                    // 入库/出库入口改到「穿戴甲列表」页按钮，菜单隐藏
                    array_merge($menu('入库管理', 'inbounds', 'inbounds', '/wholesale/inbounds/index.vue', $actions('inbounds'), 1), ['hidden' => 2]),
                    array_merge($menu('出库管理', 'outbounds', 'outbounds', '/wholesale/outbounds/index.vue', $actions('outbounds'), 2), ['hidden' => 2]),
                    $menu('扫码出库', 'scan-outbound', 'scanOutbound', '/wholesale/scanOutbound/index.vue', [
                        [
                            'parent_id' => 0,
                            'permission_name' => '扫码出库',
                            'route' => '',
                            'icon' => '',
                            'module' => 'wholesale',
                            'permission_mark' => 'scanOutbound@scan',
                            'component' => '',
                            'redirect' => '',
                            'keepalive' => 1,
                            'type' => 3,
                            'hidden' => 1,
                            'sort' => 1,
                            'active_menu' => '',
                            'creator_id' => 1,
                        ],
                    ], 3),
                    $menu('穿戴甲列表', 'stock-query', 'stockQuery', '/wholesale/stockQuery/index.vue', $actions('stockQuery'), 4),
                    $menu('库存流水', 'stock-logs', 'stockLogs', '/wholesale/stockLogs/index.vue', $actions('stockLogs'), 5),
                ],
            ],
        ];
    }
};

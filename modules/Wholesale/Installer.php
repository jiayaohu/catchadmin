<?php

namespace Modules\Wholesale;

use Catch\Support\Module\Installer as ModuleInstaller;
use Modules\Wholesale\Providers\WholesaleServiceProvider;

class Installer extends ModuleInstaller
{
    protected function info(): array
    {
        return [
            'title' => '批发管理',
            'name' => 'wholesale',
            'path' => 'Wholesale',
            'keywords' => '批发,穿戴甲,订货,库存',
            'description' => '批发业务：商品、库存、白名单、订货单、公司配置',
            'provider' => WholesaleServiceProvider::class,
        ];
    }

    protected function requirePackages(): void
    {
    }

    protected function removePackages(): void
    {
    }
}

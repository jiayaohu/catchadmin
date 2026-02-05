<?php

namespace Modules\App_index_emnu;

use Catch\Support\Module\Installer as ModuleInstaller;
use Modules\App_index_emnu\Providers\App_index_emnuServiceProvider;

class Installer extends ModuleInstaller
{
    protected function info(): array
    {
        // TODO: Implement info() method.
        return [
            'title' => '菜单配置',
            'name' => 'app_index_emnu',
            'path' => 'App_index_emnu',
            'keywords' => '',
            'description' => '',
            'provider' => App_index_emnuServiceProvider::class,
        ];
    }

    protected function requirePackages(): void
    {
        // TODO: Implement requirePackages() method.
    }

    protected function removePackages(): void
    {
        // TODO: Implement removePackages() method.
    }
}

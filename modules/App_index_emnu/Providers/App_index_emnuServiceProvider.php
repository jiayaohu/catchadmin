<?php

namespace Modules\App_index_emnu\Providers;

use Catch\CatchAdmin;
use Catch\Providers\CatchModuleServiceProvider;

class App_index_emnuServiceProvider extends CatchModuleServiceProvider
{
    /**
     * route path
     *
     * @return string
     */
    public function moduleName(): string
    {
        // TODO: Implement path() method.
        return 'app_index_emnu';
    }
}

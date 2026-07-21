<?php

namespace Modules\Wholesale\Providers;

use Catch\Providers\CatchModuleServiceProvider;

class WholesaleServiceProvider extends CatchModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'wholesale';
    }
}

<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | 微信小程序配置（与家和集环境变量对齐）
    |--------------------------------------------------------------------------
    */
    'wechat' => [
        'app_id' => env('WECHAT_MINI_APP_ID', env('WECHAT_MINI_APPID', '')),
        'app_secret' => env('WECHAT_MINI_APP_SECRET', env('WECHAT_MINI_SECRET', '')),
    ],
];

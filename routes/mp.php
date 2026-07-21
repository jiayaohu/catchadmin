<?php

declare(strict_types=1);

use App\Http\Controllers\Mp\AuthController;
use App\Http\Controllers\Mp\CatalogController;
use App\Http\Middleware\MpAuthMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 微信小程序 API（应用层 app/）
| 前缀：/api/mp
| 数据来源：管理台 Wholesale 模块表（分类/商品/库存/公司配置/客户）
|--------------------------------------------------------------------------
*/

// 公开接口
Route::get('company', [CatalogController::class, 'company']);
Route::get('categories', [CatalogController::class, 'categories']);
Route::get('products', [CatalogController::class, 'products']);
Route::get('products/{id}', [CatalogController::class, 'productShow']);

// 微信登录（login / wxlogin 同义，参数对齐家和集）
Route::post('login', [AuthController::class, 'login']);
Route::post('wxlogin', [AuthController::class, 'login']);

// 需登录
Route::middleware(MpAuthMiddleware::class)->group(function () {
    Route::get('profile', [AuthController::class, 'profile']);
    Route::post('logout', [AuthController::class, 'logout']);
});

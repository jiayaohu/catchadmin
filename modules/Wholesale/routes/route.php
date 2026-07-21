<?php

use Illuminate\Support\Facades\Route;
use Modules\Wholesale\Http\Controllers\AddressController;
use Modules\Wholesale\Http\Controllers\CategoryController;
use Modules\Wholesale\Http\Controllers\CompanyConfigController;
use Modules\Wholesale\Http\Controllers\MpUserController;
use Modules\Wholesale\Http\Controllers\OrderController;
use Modules\Wholesale\Http\Controllers\ProductController;
use Modules\Wholesale\Http\Controllers\ProductSkuController;
use Modules\Wholesale\Http\Controllers\StockInboundController;
use Modules\Wholesale\Http\Controllers\StockLogController;
use Modules\Wholesale\Http\Controllers\StockOutboundController;
use Modules\Wholesale\Http\Controllers\StockQueryController;

Route::prefix('wholesale')->group(function () {
    // 管理台：通用配置
    Route::adminResource('company', CompanyConfigController::class);

    // 分类
    Route::get('categories/options', [CategoryController::class, 'options']);
    Route::adminResource('categories', CategoryController::class);

    // 商品（具体路由须在 resource 前）
    Route::get('products/barcode/find', [ProductController::class, 'findByBarcode']);
    Route::post('products/import', [ProductController::class, 'import']);
    Route::put('products/enable/{id}', [ProductController::class, 'enable']);
    Route::put('products/shelf/{id}', [ProductController::class, 'shelf']);
    Route::adminResource('products', ProductController::class);

    // SKU 下拉
    Route::get('skus/options', [ProductSkuController::class, 'options']);

    // 客户列表
    Route::get('mp-users', [MpUserController::class, 'index']);
    Route::get('mp-users/{id}', [MpUserController::class, 'show']);
    Route::put('mp-users/{id}/approve', [MpUserController::class, 'approve']);
    Route::put('mp-users/{id}/reject', [MpUserController::class, 'reject']);
    Route::put('mp-users/{id}/whitelist', [MpUserController::class, 'whitelist']);

    // 地址
    Route::get('addresses', [AddressController::class, 'index']);
    Route::get('addresses/{id}', [AddressController::class, 'show']);

    // 订货单
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::put('orders/{id}/confirm', [OrderController::class, 'confirm']);
    Route::put('orders/{id}/ship', [OrderController::class, 'ship']);
    Route::put('orders/{id}/complete', [OrderController::class, 'complete']);
    Route::put('orders/{id}/cancel', [OrderController::class, 'cancel']);
    Route::get('orders/{id}', [OrderController::class, 'show']);

    // 入库
    Route::get('inbounds', [StockInboundController::class, 'index']);
    Route::post('inbounds', [StockInboundController::class, 'store']);
    Route::get('inbounds/{id}', [StockInboundController::class, 'show']);

    // 出库
    Route::get('outbounds', [StockOutboundController::class, 'index']);
    Route::post('outbounds/scan', [StockOutboundController::class, 'scan']);
    Route::post('outbounds', [StockOutboundController::class, 'store']);
    Route::get('outbounds/{id}', [StockOutboundController::class, 'show']);

    // 库存查询 / 流水
    Route::get('stock-query', [StockQueryController::class, 'index']);
    Route::get('stock-logs', [StockLogController::class, 'index']);
    Route::get('stock-logs/{id}', [StockLogController::class, 'show']);
});

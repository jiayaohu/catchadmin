<?php

use Illuminate\Support\Facades\Route;
use Modules\App_index_emnu\Http\Controllers\AppIndexEmnuController;

Route::prefix('app_index_emnu')->group(function(){
    
	Route::adminResource('app/index/emnu', AppIndexEmnuController::class);
	//next
});

<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
    ->prefix("orders")
    ->group(function () {
        Route::get("/{id}", [OrderController::class, "getOrderById"]);
        Route::post("/", [OrderController::class, "store"]);
    });

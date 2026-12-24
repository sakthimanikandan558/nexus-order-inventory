<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'orders.create')->name('orders.create');
Route::view('/orders/history', 'orders.history')->name('orders.history');
Route::view('/inventory', 'inventory.index')->name('inventory.index');

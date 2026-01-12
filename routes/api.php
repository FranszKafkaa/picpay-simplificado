<?php

use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user/{user}', [UserController::class, 'show']);

Route::post('/transfer', [TransferController::class, 'create']);
Route::get('/transfer/{transfer}', [TransferController::class, 'show']);
Route::get('/transfer/{transfer}/notification', [TransferController::class, 'notification']);

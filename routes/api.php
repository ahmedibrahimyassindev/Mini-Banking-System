<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BeneficiaryController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\TransferController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);

        Route::apiResource('accounts', AccountController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('accounts/{account}/freeze', [AccountController::class, 'freeze']);
        Route::post('accounts/{account}/unfreeze', [AccountController::class, 'unfreeze']);
        Route::post('accounts/{account}/deposit', [AccountController::class, 'deposit']);
        Route::post('accounts/{account}/withdraw', [AccountController::class, 'withdraw']);

        Route::post('transfers', [TransferController::class, 'store']);
        Route::get('transfers/{reference}', [TransferController::class, 'show']);

        Route::get('transactions', [TransactionController::class, 'index']);
        Route::get('transactions/{reference}', [TransactionController::class, 'show']);

        Route::apiResource('beneficiaries', BeneficiaryController::class)->only(['index', 'store', 'destroy']);
    });
});

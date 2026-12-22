<?php

use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TransferController::class, 'home'])->name('home');

Route::post('/send', [TransferController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('transfers.store');

Route::get('/sent/{code}', [TransferController::class, 'created'])
    ->middleware('signed')
    ->where('code', '[A-Za-z0-9]{4}')
    ->name('transfers.created');

Route::post('/lookup', [TransferController::class, 'lookup'])
    ->middleware('throttle:15,1')
    ->name('transfers.lookup');

Route::get('/r/{code}', [TransferController::class, 'show'])
    ->where('code', '[A-Za-z0-9]{4}')
    ->name('transfers.show');

Route::get('/r/{code}/download', [TransferController::class, 'download'])
    ->where('code', '[A-Za-z0-9]{4}')
    ->name('transfers.download');

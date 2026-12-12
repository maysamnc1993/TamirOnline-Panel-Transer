<?php
use App\Http\Controllers\Admin\CallRoomController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','verified.mobile','throttle:60,1'])->prefix('admin/call-room')
    ->name('callroom.')->controller(CallRoomController::class)->group(function(){
        Route::get('/', 'index')->name('index');
        Route::put('/province','change')->name('change');
        Route::post('/release','publish')->name('publish');
    });
Route::prefix('v1/chatrava/updates')->controller(CallRoomController::class)->group(function(){
    Route::get('/latest.json','latest')->middleware('throttle:240,1');
    Route::get('/{version}/setup.exe','download')->middleware('throttle:60,1');
});
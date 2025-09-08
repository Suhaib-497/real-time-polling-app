<?php

use App\Http\Controllers\PollController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/polls',[PollController::class,'store']);
Route::post('/polls/{poll}/vote',[PollController::class,'vote']);
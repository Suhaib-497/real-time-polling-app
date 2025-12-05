<?php

use App\Http\Controllers\PollController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', function () {
        dd(auth()->user()->id);
    });
    Route::post('/polls', [PollController::class, 'store']);
    // RESTful poll routes
    Route::get('/polls/drafts', [PollController::class, 'draft']);
    Route::put('/polls/{poll}', [PollController::class, 'update']);
    Route::patch('/polls/{poll}', [PollController::class, 'update']);
    Route::delete('/polls/{poll}', [PollController::class, 'destroy']);
    // legacy endpoints kept for compatibility
    Route::get('/index', [PollController::class, 'index']);
    Route::get('/show/{optionId}', [PollController::class, 'show']);
    Route::get('/countOption/{pollId}', [PollController::class, 'countVotes']);


    Route::post('/polls/{poll}/vote', [PollController::class, 'vote']);
    // Drafts resource
});

Route::post('/register', [UserController::class, 'signUp']);
Route::post('login', [UserController::class, 'signIn']);
Route::post('/logout', [UserController::class, 'logOut']);
Route::get('/test', function () {
    echo url()->full();
});
//Route::post('/polls',[PollController::class,'store']);

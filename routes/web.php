<?php

use App\Http\Controllers\TarotAiReadingController;
use App\Http\Controllers\TarotReadingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TarotReadingController::class, 'index'])->name('home');
Route::get('/reading/{spread}', [TarotReadingController::class, 'show'])->name('reading.show');
Route::post('/reading/{spread}/shuffle', [TarotReadingController::class, 'shuffle'])->name('reading.shuffle');
Route::post('/reading/{spread}/choose', [TarotReadingController::class, 'choose'])->name('reading.choose');
Route::post('/reading/{spread}/question', [TarotReadingController::class, 'question'])->name('reading.question');
Route::post('/reading/{spread}/reset', [TarotReadingController::class, 'reset'])->name('reading.reset');
Route::post('/reading/{spread}/interpret', [TarotAiReadingController::class, 'interpret'])->name('reading.interpret');

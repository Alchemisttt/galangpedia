<?php
use App\Http\Controllers\HeroController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DraftController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/draft', [DraftController::class, 'index']);
Route::get('/draft/heroes', [DraftController::class, 'heroes']);
Route::post('/draft/analyze', [DraftController::class, 'analyze']);
Route::get('/heroes', [HeroController::class, 'index'])->name('heroes.index');
Route::get('/heroes/{id}', [HeroController::class, 'show'])->whereNumber('id')->name('heroes.show');
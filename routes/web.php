<?php

use App\Http\Controllers\OperacaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OperacaoController::class, 'index'])->name('inicio');
Route::get('/indicadores', [OperacaoController::class, 'indicadores'])->name('indicadores');
Route::post('/entregas', [OperacaoController::class, 'criar'])->name('criar');
Route::post('/entregas/{codigo}/eventos', [OperacaoController::class, 'avancar'])
    ->where('codigo', 'RT-[0-9]+')->name('avancar');

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Website\FaqController;
use App\Http\Controllers\Website\HomeController;
use App\Http\Controllers\Website\PageController;

Route::prefix('/')
    ->name('website.')
    ->middleware('web')
    ->group(function () {
        Route::get('home', [HomeController::class, 'index'])->name('home');
        Route::get('faq', [FaqController::class, 'index'])->name('faq');
        Route::get('page/{slug}', [PageController::class, 'custom'])->name('page');
    });
<?php

use App\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

Route::controller(GuideController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/buscar', 'search')->name('search');
    Route::get('/practicar', 'practice')->name('practice');
    Route::get('/repaso', 'review')->name('review');
    Route::get('/libro/{book}', 'book')->whereNumber('book')->name('book');
    Route::get('/libro/{book}/checkpoint', 'checkpoint')->whereNumber('book')->name('checkpoint');
    Route::get('/recursos', 'resources')->name('resources');
    Route::get('/basicos', 'basics')->name('basics');
    Route::get('/basicos/{slug}', 'basic')->where('slug', '[a-z0-9-]+')->name('basic');
    Route::get('/libro/{book}/{section}', 'section')->whereNumber('book')->where('section', '\d{1,2}[abAB]')->name('section');
    Route::get('/quiz/{quiz}', 'quiz')->where('quiz', '[a-z0-9-]+')->name('quiz');
});

<?php

use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/menu');

Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');

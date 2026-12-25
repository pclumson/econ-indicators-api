<?php

use App\Http\Controllers\BrowseController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/indicators');
Route::get('/indicators', BrowseController::class)->name('indicators');

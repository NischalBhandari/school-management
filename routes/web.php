<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolClassController;

Route::resource('classes', SchoolClassController::class);

Route::get('/', function () {
    return view('welcome');
});

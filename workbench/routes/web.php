<?php

use Illuminate\Support\Facades\Route;

// The script outside of a panel, loaded as a bundle loads it.
Route::view('/plain', 'plain');
Route::view('/late', 'late');

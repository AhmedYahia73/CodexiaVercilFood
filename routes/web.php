<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::redirect('/docs', '/docs/api');
Route::redirect('/api/docs', '/docs/api');

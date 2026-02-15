<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/v2x-test', function () {
    return view('v2x-test');
});

Route::get('/v2x-monitor', function () {
    return view('v2x-monitor');
});

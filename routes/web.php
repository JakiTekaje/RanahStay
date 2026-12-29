
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'page' => 'ai-risk-center'
    ]);
});

Route::get('/risk-map', function () {
    return view('welcome', [
        'page' => 'risk-map'
    ]);
});

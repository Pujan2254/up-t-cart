<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ['message' => 'UP-T Cart API', 'version' => '1.0.0'];
});

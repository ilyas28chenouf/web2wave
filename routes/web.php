<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin pages
Route::get('/admin', function () {
    return view('admin.index');
});

Route::get('/admin/submissions', function () {
    return view('submissions.index');
});

// Runner page
Route::get('/run/{slug}', function (string $slug) {
    return view('run.show', ['slug' => $slug]);
});

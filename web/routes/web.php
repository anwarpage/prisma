<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'marketing.welcome')->name('landing');

Route::view('/login', 'auth.login')->name('login');

Route::post('/login', function (Request $request) {
    $role = in_array($request->input('role'), ['SUPER_ADMIN', 'MENTOR', 'INTERN'], true)
        ? $request->input('role')
        : 'MENTOR';

    return redirect()->route('dashboard', ['role' => $role]);
})->name('login.submit');

Route::get('/dashboard', function (Request $request) {
    $role = in_array($request->query('role'), ['SUPER_ADMIN', 'MENTOR', 'INTERN'], true)
        ? $request->query('role')
        : 'MENTOR';

    return view('dashboard.preview', ['role' => $role]);
})->name('dashboard');


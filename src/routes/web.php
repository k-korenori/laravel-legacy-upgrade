<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', 'ProductController@index');
Route::get('/products/{id}', 'ProductController@show');

Route::get('/register', 'MemberController@showRegister');
Route::post('/register', 'MemberController@register');
Route::get('/login', 'MemberController@showLogin')->name('login');
Route::post('/login', 'MemberController@login');
Route::post('/logout', 'MemberController@logout');

Route::middleware('auth')->group(function () {
    Route::get('/mypage', 'MypageController@index');
    Route::get('/mypage/orders/{id}', 'MypageController@order');
    Route::get('/mypage/edit', 'MypageController@edit');
    Route::post('/mypage/edit', 'MypageController@update');

    Route::get('/cart', 'CartController@index');
    Route::post('/cart/add', 'CartController@add');
    Route::post('/cart/update', 'CartController@update');
    Route::post('/cart/delete', 'CartController@delete');

    Route::get('/order/confirm', 'OrderController@confirm');
    Route::post('/order/complete', 'OrderController@complete');
    Route::get('/order/thanks', 'OrderController@thanks');
});

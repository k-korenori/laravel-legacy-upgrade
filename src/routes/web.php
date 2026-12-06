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
    Route::get('/mypage/points', 'MypageController@points');
    Route::get('/mypage/subscriptions', 'SubscriptionController@index');
    Route::post('/mypage/subscriptions/skip', 'SubscriptionController@skip');
    Route::post('/mypage/subscriptions/cancel', 'SubscriptionController@cancel');
    Route::post('/mypage/subscriptions/change', 'SubscriptionController@change');
    Route::get('/mypage/edit', 'MypageController@edit');
    Route::post('/mypage/edit', 'MypageController@update');

    Route::get('/cart', 'CartController@index');
    Route::post('/cart/add', 'CartController@add');
    Route::post('/cart/update', 'CartController@update');
    Route::post('/cart/delete', 'CartController@delete');

    Route::get('/subscription/{productId}', 'SubscriptionController@create');
    Route::post('/subscription', 'SubscriptionController@store');

    Route::get('/order/confirm', 'OrderController@confirm');
    Route::post('/order/complete', 'OrderController@complete');
    Route::get('/order/thanks', 'OrderController@thanks');
});

// 管理画面
Route::get('/admin/login', 'Admin\LoginController@showLogin');
Route::post('/admin/login', 'Admin\LoginController@login');
Route::post('/admin/logout', 'Admin\LoginController@logout');
Route::get('/admin/orders/csv', 'Admin\OrderController@csv');

Route::middleware('auth:admin')->prefix('admin')->group(function () {
    Route::get('/', function () {
        return redirect('/admin/orders');
    });
    Route::get('/orders', 'Admin\OrderController@index');
    Route::get('/orders/{id}', 'Admin\OrderController@show');
    Route::post('/orders/{id}/status', 'Admin\OrderController@updateStatus');

    Route::get('/customers', 'Admin\CustomerController@index');
    Route::get('/customers/{id}', 'Admin\CustomerController@show');
    Route::post('/subscriptions/{id}', 'Admin\CustomerController@updateSubscription');
    Route::get('/subscriptions/{id}/cancel', 'Admin\CustomerController@cancelSubscription');
});

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Cart;
use App\Product;

class CartController extends Controller
{
    public function index()
    {
        $carts = Cart::where('user_id', Auth::id())->get();
        $subtotal = 0;
        foreach ($carts as $cart) {
            $cart->product = Product::find($cart->product_id);
            $subtotal += $cart->price * $cart->quantity;
        }
        // 5000円以上で送料無料
        $shipping = $subtotal >= 5000 ? 0 : 500;
        if (count($carts) == 0) {
            $shipping = 0;
        }

        return view('cart.index', [
            'carts' => $carts,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
        ]);
    }

    // カートに入れる
    public function add(Request $request)
    {
        $product = Product::find($request->product_id);
        if (!$product || $product->is_public != 1) {
            return redirect('/')->with('error', '商品が見つかりません');
        }
        $quantity = (int)$request->quantity;
        if ($quantity < 1) {
            $quantity = 1;
        }

        $cart = Cart::where('user_id', Auth::id())->where('product_id', $product->id)->first();
        if ($cart) {
            $cart->quantity = $cart->quantity + $quantity;
            $cart->save();
        } else {
            $cart = new Cart();
            $cart->user_id = Auth::id();
            $cart->product_id = $product->id;
            $cart->price = $request->price;
            $cart->quantity = $quantity;
            $cart->save();
        }

        return redirect('/cart')->with('message', $product->name . ' をカートに入れました');
    }

    public function update(Request $request)
    {
        $cart = Cart::where('id', $request->cart_id)->where('user_id', Auth::id())->first();
        if ($cart) {
            if ((int)$request->quantity <= 0) {
                $cart->delete();
            } else {
                $cart->quantity = (int)$request->quantity;
                $cart->save();
            }
        }
        return redirect('/cart');
    }

    public function delete(Request $request)
    {
        Cart::where('id', $request->cart_id)->where('user_id', Auth::id())->delete();
        return redirect('/cart');
    }
}

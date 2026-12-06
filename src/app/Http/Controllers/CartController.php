<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        // 2021/03 北海道・沖縄は別料金（送料無料の対象外）
        $address = Auth::user()->address;
        if (strpos($address, '北海道') === 0) {
            $shipping = 1000;
        } elseif (strpos($address, '沖縄県') === 0) {
            $shipping = 1200;
        }
        if (count($carts) == 0) {
            $shipping = 0;
        }

        // 2020/04 春の青汁キャンペーン（OrderController と合わせること！）
        $campaign = false;
        $campaignGift = false;
        if (date('Y-m-d H:i:s') >= '2020-04-01 00:00:00' && date('Y-m-d H:i:s') <= '2099-12-31 23:59:59') {
            $campaign = true;
            foreach ($carts as $cart) {
                if ($cart->product_id == 1 || $cart->product_id == 3) {
                    $campaignGift = true;
                }
            }
        }

        // 2023/06 夏の黒酢キャンペーン
        $summer = false;
        $summerGift = false;
        if (date('Y-m-d') >= '2023-06-01' && date('Y-m-d') <= '2099-12-31') {
            $summer = true;
            foreach ($carts as $cart) {
                if ($cart->product_id == 2) {
                    $summerGift = true;
                }
            }
        }

        return view('cart.index', [
            'summer' => $summer,
            'summerGift' => $summerGift,
            'campaign' => $campaign,
            'campaignGift' => $campaignGift,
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

        // 2020/08 お試しセット(4)はお一人様1回まで
        if ($product->id == 4) {
            $bought = DB::select("select count(*) as cnt from order_items oi inner join orders o on o.id = oi.order_id where o.user_id = " . Auth::id() . " and oi.product_id = 4 and o.status <> 'canceled'");
            if ($bought[0]->cnt > 0) {
                return redirect('/products/4')->with('error', 'お試しセットはお一人様1回限りです');
            }
            $quantity = 1;
            $inCart = Cart::where('user_id', Auth::id())->where('product_id', 4)->first();
            if ($inCart) {
                return redirect('/cart')->with('error', 'お試しセットはすでにカートに入っています');
            }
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

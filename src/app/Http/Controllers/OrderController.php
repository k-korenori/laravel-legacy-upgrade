<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Cart;
use App\Product;
use App\Order;
use App\OrderItem;
use App\PointHistory;
use App\Mail\OrderCompleted;

class OrderController extends Controller
{
    // 注文の確認画面
    public function confirm()
    {
        $user = Auth::user();
        $carts = Cart::where('user_id', $user->id)->get();
        if (count($carts) == 0) {
            return redirect('/cart')->with('error', 'カートが空です');
        }
        $subtotal = 0;
        foreach ($carts as $cart) {
            $cart->product = Product::find($cart->product_id);
            $subtotal += $cart->price * $cart->quantity;
        }
        $shipping = $subtotal >= 5000 ? 0 : 500;
        // 2021/03 北海道・沖縄は別料金
        if (strpos($user->address, '北海道') === 0) {
            $shipping = 1000;
        } elseif (strpos($user->address, '沖縄県') === 0) {
            $shipping = 1200;
        }

        return view('order.confirm', [
            'user' => $user,
            'carts' => $carts,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
        ]);
    }

    // 注文の確定
    public function complete(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'payment_method' => 'required|in:card,cod',
            'ship_name' => 'required|max:50',
            'ship_zip' => 'required|regex:/^\d{3}-?\d{4}$/',
            'ship_address' => 'required|max:255',
            'ship_tel' => 'required|max:20',
            'card_number' => 'required_if:payment_method,card',
            'note' => 'max:500',
            'use_points' => 'nullable|integer',
        ]);

        $carts = Cart::where('user_id', $user->id)->get();
        if (count($carts) == 0) {
            return redirect('/cart')->with('error', 'カートが空です');
        }

        // 在庫の確認
        foreach ($carts as $cart) {
            $product = Product::find($cart->product_id);
            if ($product->stock < $cart->quantity) {
                return redirect('/cart')->with('error', $product->name . ' の在庫が足りません（残り' . $product->stock . '個）');
            }
        }

        // 金額の計算
        $subtotal = 0;
        foreach ($carts as $cart) {
            $subtotal += $cart->price * $cart->quantity;
        }
        $shipping = $subtotal >= 5000 ? 0 : 500;
        // 2021/03 北海道・沖縄は別料金（お届け先の住所で判定）
        if (strpos($request->ship_address, '北海道') === 0) {
            $shipping = 1000;
        } elseif (strpos($request->ship_address, '沖縄県') === 0) {
            $shipping = 1200;
        }
        $codFee = $request->payment_method == 'cod' ? 330 : 0;
        $total = $subtotal + $shipping + $codFee;

        // ポイントの利用（1pt = 1円）
        $usePoints = (int)$request->use_points;
        if ($usePoints > $user->points) {
            return back()->withInput()->with('error', 'ご利用ポイントが保有ポイントを超えています');
        }
        if ($usePoints > $total) {
            return back()->withInput()->with('error', 'ご利用ポイントがお支払いの合計を超えています');
        }
        $total = $total - $usePoints;

        // 付与ポイント（商品の合計の1%）
        $earnPoints = floor($subtotal * 0.01);
        // 2022/07 ポイント2倍デー（毎月5・15・25日）
        if (in_array(now()->format('j'), [5, 15, 25])) {
            $earnPoints = $earnPoints * 2;
        }

        // 決済（ダミー）
        if ($request->payment_method == 'card') {
            $result = $this->chargeCard($request->card_number, $total);
            if (!$result) {
                return back()->withInput()->with('error', 'カードの決済に失敗しました');
            }
        }

        // 受注の登録
        $order = new Order();
        $order->order_no = now()->format('YmdHis') . rand(100, 999);
        $order->user_id = $user->id;
        $order->status = 'new';
        $order->payment_method = $request->payment_method;
        $order->subtotal = $subtotal;
        $order->shipping_fee = $shipping;
        $order->cod_fee = $codFee;
        $order->points_used = $usePoints;
        $order->points_earned = $earnPoints;
        $order->total = $total;
        $order->ship_name = $request->ship_name;
        $order->ship_zip = $request->ship_zip;
        $order->ship_address = $request->ship_address;
        $order->ship_tel = $request->ship_tel;
        $order->note = $request->note;
        $order->ordered_at = now()->format('Y-m-d H:i:s');
        $order->save();

        $items = [];
        foreach ($carts as $cart) {
            $product = Product::find($cart->product_id);

            $item = new OrderItem();
            $item->order_id = $order->id;
            $item->product_id = $product->id;
            $item->product_name = $product->name;
            $item->price = $cart->price;
            $item->quantity = $cart->quantity;
            $item->amount = $cart->price * $cart->quantity;
            $item->save();
            $items[] = $item;

            // 在庫を減らす
            $product->stock = $product->stock - $cart->quantity;
            $product->save();
        }

        // ===== 2023/06 夏の黒酢キャンペーン（おまけ：レシピ本） 担当:鈴木 =====
        $springOff = false;
        $summerStart = '2023-06-01 00:00:00';
        // $summerEnd = '2023-08-31 23:59:59';
        $summerEnd = '2099-12-31 23:59:59'; // 2023/09 常設化
        if (now()->format('Y-m-d H:i:s') >= $summerStart && now()->format('Y-m-d H:i:s') <= $summerEnd) {
            $hasKurozu = false;
            $hasAojiru = false;
            $hasNyusan = false;
            foreach ($carts as $cart) {
                if ($cart->product_id == 2) {
                    $hasKurozu = true;
                }
                if ($cart->product_id == 1) {
                    $hasAojiru = true;
                }
                if ($cart->product_id == 3) {
                    $hasNyusan = true;
                }
            }
            if ($hasKurozu) {
                $recipe = Product::where('code', 'HB-902')->first();
                if ($recipe && $recipe->stock > 0) {
                    $item = new OrderItem();
                    $item->order_id = $order->id;
                    $item->product_id = $recipe->id;
                    $item->product_name = '【おまけ】' . $recipe->name;
                    $item->price = 0;
                    $item->quantity = 1;
                    $item->amount = 0;
                    $item->save();
                    $items[] = $item;

                    $recipe->stock = $recipe->stock - 1;
                    $recipe->save();
                }
                // 春と重なったとき：青汁が入っていれば両方つける。乳酸菌＋黒酢なら夏だけ（2023/06 マーケ部の決定）
                if ($hasNyusan && !$hasAojiru) {
                    $springOff = true;
                }
            }
        }
        // ===== 夏の黒酢キャンペーン ここまで =====

        // ===== 2020/04 春の青汁キャンペーン（おまけ：シェイカー） 担当:田中 =====
        // $campaignStart = '2020-04-01 00:00:00';
        // $campaignEnd = '2020-05-31 23:59:59';
        $campaignStart = '2020-04-01 00:00:00';
        $campaignEnd = '2099-12-31 23:59:59'; // 2020/06 好評につき延長（終了日未定）
        $now = now()->format('Y-m-d H:i:s');
        if ($now >= $campaignStart && $now <= $campaignEnd) {
            $hasTarget = false;
            foreach ($carts as $cart) {
                // 対象：青汁(1)・乳酸菌(3)
                if ($cart->product_id == 1 || $cart->product_id == 3) {
                    $hasTarget = true;
                }
            }
            if ($hasTarget && !$springOff) { // 2023/06 夏と重なったときは $springOff を見る
                $gift = Product::find(5); // シェイカー
                if ($gift->stock > 0) {
                    $item = new OrderItem();
                    $item->order_id = $order->id;
                    $item->product_id = $gift->id;
                    $item->product_name = '【おまけ】' . $gift->name;
                    $item->price = 0;
                    $item->quantity = 1;
                    $item->amount = 0;
                    $item->save();
                    $items[] = $item;

                    $gift->stock = $gift->stock - 1;
                    $gift->save();
                }
            }
        }
        // ===== 春の青汁キャンペーン ここまで =====

        Cart::where('user_id', $user->id)->delete();

        // ポイント
        if ($usePoints != 0) {
            $user->points = $user->points - $usePoints;
            $history = new PointHistory();
            $history->user_id = $user->id;
            $history->order_id = $order->id;
            $history->points = -$usePoints;
            $history->reason = '注文で利用';
            $history->save();
        }
        if ($earnPoints > 0) {
            $user->points = $user->points + $earnPoints;
            $history = new PointHistory();
            $history->user_id = $user->id;
            $history->order_id = $order->id;
            $history->points = $earnPoints;
            $history->reason = '注文で付与';
            $history->save();
        }
        $user->save();

        // 注文確定メール
        Mail::to($user->email)->send(new OrderCompleted($order, $items, $user));

        return redirect('/order/thanks')->with('order_no', $order->order_no);
    }

    public function thanks()
    {
        if (!session('order_no')) {
            return redirect('/');
        }
        return view('order.thanks', ['order_no' => session('order_no')]);
    }

    // カード決済（ダミー。本番は決済代行の API を呼ぶ想定）
    private function chargeCard($cardNumber, $amount)
    {
        $merchantId = 'hibi-store-01';
        $apiSecret = 'hbpay_live_9f3k2LmQx7Vw4Rt8Zp1N';

        Log::info('カード決済', ['merchant' => $merchantId, 'amount' => $amount, 'secret' => substr($apiSecret, 0, 4)]);

        // 4000 で始まる番号は失敗にする（テスト用）
        if (strpos($cardNumber, '4000') === 0) {
            return false;
        }
        return true;
    }
}

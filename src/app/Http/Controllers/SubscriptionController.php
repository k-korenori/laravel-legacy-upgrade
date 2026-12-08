<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Product;
use App\Order;
use App\OrderItem;
use App\PointHistory;
use App\Subscription;
use App\SubscriptionCycle;
use App\Mail\OrderCompleted;

class SubscriptionController extends Controller
{
    // 定期の申し込み画面
    public function create($productId)
    {
        $product = Product::find($productId);
        if (!$product || $product->is_public != 1 || $product->can_subscribe != 1) {
            abort(404);
        }
        $cycles = SubscriptionCycle::orderBy('sort')->get();
        $price = floor($product->price * 0.9); // 定期は10%オフ

        // 2021/09 定期の初回はお試し価格
        $firstPrices = [1 => 1980, 2 => 1980, 3 => 2480];
        $firstPrice = isset($firstPrices[$product->id]) ? $firstPrices[$product->id] : $price;

        return view('subscription.create', [
            'product' => $product,
            'cycles' => $cycles,
            'price' => $price,
            'firstPrice' => $firstPrice,
            'user' => Auth::user(),
        ]);
    }

    // 定期の申し込み（初回の注文も作る）
    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'product_id' => 'required',
            'cycle_id' => 'required|exists:subscription_cycles,id',
            'quantity' => 'required|integer|min:1|max:10',
            'payment_method' => 'required|in:card,cod',
            'card_number' => 'required_if:payment_method,card',
        ]);

        $product = Product::find($request->product_id);
        if (!$product || $product->can_subscribe != 1) {
            return redirect('/')->with('error', 'この商品は定期コースにできません');
        }
        if ($product->stock < $request->quantity) {
            return back()->withInput()->with('error', '在庫が足りません');
        }
        $cycle = SubscriptionCycle::find($request->cycle_id);

        // 金額の計算（定期は10%オフ）
        $price = floor($product->price * 0.9);
        // 2021/09 定期の初回はお試し価格（2回目から10%オフ）
        $firstPrices = [1 => 1980, 2 => 1980, 3 => 2480];
        if (isset($firstPrices[$product->id])) {
            $price = $firstPrices[$product->id];
        }
        $subtotal = $price * $request->quantity;
        // $shipping = $subtotal >= 5000 ? 0 : 500;
        $shipping = 0; // 2021/09 定期は送料無料
        $codFee = $request->payment_method == 'cod' ? 330 : 0;
        $total = $subtotal + $shipping + $codFee;
        $earnPoints = floor($subtotal * 0.01);
        // 2022/07 ポイント2倍デー（定期の申し込みも対象）
        if (in_array(now()->format('j'), [5, 15, 25])) {
            $earnPoints = $earnPoints * 2;
        }

        // 決済（ダミー）
        if ($request->payment_method == 'card') {
            if (strpos($request->card_number, '4000') === 0) {
                return back()->withInput()->with('error', 'カードの決済に失敗しました');
            }
        }

        // 次回のお届け日
        $next = Carbon::today();
        if ($cycle->months) {
            $next = $next->addMonths($cycle->months);
        } else {
            $next = $next->addDays($cycle->days);
        }

        // 定期設定
        $subscription = new Subscription();
        $subscription->user_id = $user->id;
        $subscription->product_id = $product->id;
        $subscription->cycle_id = $cycle->id;
        $subscription->quantity = $request->quantity;
        $subscription->payment_method = $request->payment_method;
        $subscription->card_number = $request->payment_method == 'card' ? $request->card_number : null;
        $subscription->next_delivery_date = $next->format('Y-m-d');
        $subscription->delivered_count = 1;
        $subscription->save();

        // 初回の受注
        $order = new Order();
        $order->order_no = now()->format('YmdHis') . rand(100, 999);
        $order->user_id = $user->id;
        $order->subscription_id = $subscription->id;
        $order->status = 'new';
        $order->payment_method = $request->payment_method;
        $order->subtotal = $subtotal;
        $order->shipping_fee = $shipping;
        $order->cod_fee = $codFee;
        $order->points_used = 0;
        $order->points_earned = $earnPoints;
        $order->total = $total;
        $order->ship_name = $user->name;
        $order->ship_zip = $user->zip;
        $order->ship_address = $user->address;
        $order->ship_tel = $user->tel;
        $order->ordered_at = now()->format('Y-m-d H:i:s');
        $order->save();

        $item = new OrderItem();
        $item->order_id = $order->id;
        $item->product_id = $product->id;
        $item->product_name = $product->name . '（定期・初回）';
        $item->price = $price;
        $item->quantity = $request->quantity;
        $item->amount = $subtotal;
        $item->save();

        $product->stock = $product->stock - $request->quantity;
        $product->save();

        if ($earnPoints > 0) {
            $user->points = $user->points + $earnPoints;
            $user->save();
            $history = new PointHistory();
            $history->user_id = $user->id;
            $history->order_id = $order->id;
            $history->points = $earnPoints;
            $history->reason = '注文で付与';
            $history->save();
        }

        Mail::to($user->email)->send(new OrderCompleted($order, [$item], $user));

        return redirect('/mypage/subscriptions')->with('message', '定期コースのお申し込みが完了しました（注文番号：' . $order->order_no . '）');
    }

    // 定期の一覧（マイページ）
    public function index()
    {
        $subscriptions = Subscription::where('user_id', Auth::id())->orderBy('id', 'desc')->get();
        $cycles = SubscriptionCycle::orderBy('sort')->get();
        return view('subscription.index', ['subscriptions' => $subscriptions, 'cycles' => $cycles]);
    }

    // 次回をスキップ
    public function skip(Request $request)
    {
        $subscription = Subscription::where('id', $request->subscription_id)->where('user_id', Auth::id())->first();
        if (!$subscription || $subscription->canceled_at) {
            return redirect('/mypage/subscriptions')->with('error', '定期コースが見つかりません');
        }
        $cycle = SubscriptionCycle::find($subscription->cycle_id);

        $next = Carbon::parse($subscription->next_delivery_date);
        if ($cycle->months) {
            $next = $next->addMonths($cycle->months);
        } else {
            $next = $next->addDays($cycle->days);
        }
        $subscription->next_delivery_date = $next->format('Y-m-d');
        $subscription->save();

        return redirect('/mypage/subscriptions')->with('message', '次回のお届けをスキップしました（次のお届け：' . $subscription->next_delivery_date . '）');
    }

    // 解約
    public function cancel(Request $request)
    {
        $subscription = Subscription::where('id', $request->subscription_id)->where('user_id', Auth::id())->first();
        if (!$subscription || $subscription->canceled_at) {
            return redirect('/mypage/subscriptions')->with('error', '定期コースが見つかりません');
        }
        // 2023/02 青汁(1)・乳酸菌(3)の定期は、3回受け取るまで解約できない（お電話で受付）
        if (($subscription->product_id == 1 || $subscription->product_id == 3) && $subscription->delivered_count < 3) {
            return redirect('/mypage/subscriptions')->with('error', 'この定期コースは3回目のお届けまで解約できません。お電話（0120-000-000）でご相談ください');
        }

        $subscription->canceled_at = now()->format('Y-m-d H:i:s');
        $subscription->save();

        return redirect('/mypage/subscriptions')->with('message', '定期コースを解約しました');
    }

    // 2023/02 次回お届け日・周期の変更（解約の引き止めのため、マイページで変えられるようにした）
    public function change(Request $request)
    {
        $request->validate([
            'next_delivery_date' => 'required|date',
            'cycle_id' => 'required|exists:subscription_cycles,id',
        ]);

        $subscription = Subscription::where('id', $request->subscription_id)->where('user_id', Auth::id())->first();
        if (!$subscription || $subscription->canceled_at) {
            return redirect('/mypage/subscriptions')->with('error', '定期コースが見つかりません');
        }
        $subscription->next_delivery_date = $request->next_delivery_date;
        $subscription->cycle_id = $request->cycle_id;
        $subscription->save();

        return redirect('/mypage/subscriptions')->with('message', 'お届け日・周期を変更しました（次のお届け：' . $subscription->next_delivery_date . '）');
    }
}

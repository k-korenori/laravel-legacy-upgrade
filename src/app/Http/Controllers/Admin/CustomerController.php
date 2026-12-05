<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\User;
use App\Order;
use App\PointHistory;
use App\Subscription;
use App\SubscriptionCycle;

class CustomerController extends Controller
{
    // 顧客の一覧・検索
    public function index(Request $request)
    {
        $query = User::query();
        if ($request->keyword != '') {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                  ->orWhere('kana', 'like', '%' . $keyword . '%')
                  ->orWhere('email', 'like', '%' . $keyword . '%')
                  ->orWhere('tel', 'like', '%' . $keyword . '%');
            });
        }
        $customers = $query->orderBy('id', 'desc')->paginate(20);

        return view('admin.customers.index', ['customers' => $customers, 'keyword' => $request->keyword]);
    }

    // 顧客の詳細（注文・定期・ポイント）
    public function show($id)
    {
        $customer = User::find($id);
        if (!$customer) {
            abort(404);
        }
        $orders = Order::where('user_id', $id)->orderBy('id', 'desc')->get();
        $subscriptions = Subscription::where('user_id', $id)->orderBy('id', 'desc')->get();
        $histories = PointHistory::where('user_id', $id)->orderBy('id', 'desc')->limit(20)->get();
        $cycles = SubscriptionCycle::orderBy('sort')->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'subscriptions' => $subscriptions,
            'histories' => $histories,
            'cycles' => $cycles,
        ]);
    }

    // 定期の変更（次回お届け日・周期・数量）
    public function updateSubscription(Request $request, $id)
    {
        $request->validate([
            'next_delivery_date' => 'required|date',
            'cycle_id' => 'required|exists:subscription_cycles,id',
            'quantity' => 'required|integer|min:1|max:10',
        ]);

        $subscription = Subscription::find($id);
        if (!$subscription) {
            abort(404);
        }
        $subscription->next_delivery_date = $request->next_delivery_date;
        $subscription->cycle_id = $request->cycle_id;
        $subscription->quantity = $request->quantity;
        $subscription->save();

        return redirect('/admin/customers/' . $subscription->user_id)->with('message', '定期コースを変更しました');
    }

    // 定期の解約（電話で受けたとき）
    public function cancelSubscription($id)
    {
        $subscription = Subscription::find($id);
        if (!$subscription) {
            abort(404);
        }
        $subscription->canceled_at = date('Y-m-d H:i:s');
        $subscription->save();

        return redirect('/admin/customers/' . $subscription->user_id)->with('message', '定期コースを解約しました');
    }
}

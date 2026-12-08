<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Order;
use App\OrderItem;
use App\PointHistory;

class MypageController extends Controller
{
    // マイページ（注文履歴）
    public function index()
    {
        $user = Auth::user();
        $orders = Order::where('user_id', $user->id)->orderBy('id', 'desc')->get();
        foreach ($orders as $order) {
            $order->item_count = OrderItem::where('order_id', $order->id)->count();
        }
        return view('mypage.index', ['user' => $user, 'orders' => $orders]);
    }

    // 注文の詳細
    public function order($id)
    {
        $order = Order::where('user_id', Auth::id())->find($id); // 自分の注文だけ。他人の注文も「無い」と同じ 404
        if (!$order) {
            abort(404);
        }
        $items = OrderItem::where('order_id', $order->id)->get();
        return view('mypage.order', ['order' => $order, 'items' => $items]);
    }

    // ポイントの履歴
    public function points()
    {
        $user = Auth::user();
        $histories = PointHistory::where('user_id', $user->id)->orderBy('id', 'desc')->get();
        return view('mypage.points', ['user' => $user, 'histories' => $histories]);
    }

    public function edit()
    {
        return view('mypage.edit', ['user' => Auth::user()]);
    }

    // 会員情報の変更
    public function update(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'name' => 'required|max:50',
            'kana' => 'required|max:50',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'zip' => 'required|regex:/^\d{3}-?\d{4}$/',
            'address' => 'required|max:255',
            'tel' => 'required|max:20',
        ]);

        $user->fill($request->except(['_token']));
        $user->save();

        return redirect('/mypage')->with('message', '会員情報を変更しました');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Order;
use App\OrderItem;
use App\User;

class OrderController extends Controller
{
    // 注文一覧・検索
    public function index(Request $request)
    {
        $query = $this->search($request);
        $orders = $query->orderBy('orders.id', 'desc')->paginate(20);

        return view('admin.orders.index', [
            'orders' => $orders,
            'req' => $request->all(),
        ]);
    }

    // 注文の詳細
    public function show($id)
    {
        $order = Order::find($id);
        if (!$order) {
            abort(404);
        }
        $items = OrderItem::where('order_id', $order->id)->get();
        $user = User::find($order->user_id);

        return view('admin.orders.show', ['order' => $order, 'items' => $items, 'user' => $user]);
    }

    // 注文の状態を変える（発送済み・キャンセル）
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:new,shipped,canceled']);

        $order = Order::find($id);
        if (!$order) {
            abort(404);
        }
        $order->status = $request->status;
        $order->save();

        return redirect('/admin/orders/' . $id)->with('message', '注文の状態を変更しました');
    }

    // CSV の書き出し（検索の条件をそのまま使う）
    public function csv(Request $request)
    {
        // 旧管理機能（会員の is_admin）からも使っているので、両方を通す
        if (!Auth::guard('admin')->check() && !(Auth::check() && Auth::user()->is_admin == 1)) {
            abort(403);
        }

        $orders = $this->search($request)->orderBy('orders.id', 'asc')->get();

        $lines = [];
        $lines[] = ['注文番号', '注文日時', '種別', '状態', '会員ID', '会員名', 'メールアドレス', '支払い方法', '商品の合計', '送料', '代引き手数料', '利用ポイント', '合計', 'お届け先の名前', '郵便番号', '住所', '電話番号', 'お届け予定日', '商品', '備考'];
        foreach ($orders as $order) {
            $user = User::find($order->user_id);
            $items = OrderItem::where('order_id', $order->id)->get();
            $itemText = '';
            foreach ($items as $item) {
                $itemText .= $item->product_name . '×' . $item->quantity . ' ';
            }
            $lines[] = [
                $order->order_no,
                $order->ordered_at,
                $order->subscription_id ? '定期' : '通常',
                $order->status,
                $order->user_id,
                $user ? $user->name : '',
                $user ? $user->email : '',
                $order->payment_method,
                $order->subtotal,
                $order->shipping_fee,
                $order->cod_fee,
                $order->points_used,
                $order->total,
                $order->ship_name,
                $order->ship_zip,
                $order->ship_address,
                $order->ship_tel,
                $order->delivery_date,
                trim($itemText),
                $order->note,
            ];
        }

        $csv = '';
        foreach ($lines as $line) {
            $csv .= '"' . implode('","', $line) . '"' . "\r\n";
        }
        $csv = mb_convert_encoding($csv, 'SJIS-win', 'UTF-8');

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename="orders_' . date('Ymd_His') . '.csv"',
        ]);
    }

    // 検索の条件
    private function search(Request $request)
    {
        $query = Order::select('orders.*')->leftJoin('users', 'users.id', '=', 'orders.user_id');

        if ($request->order_no != '') {
            $query->where('orders.order_no', $request->order_no);
        }
        if ($request->name != '') {
            $query->where(function ($q) use ($request) {
                $q->where('users.name', 'like', '%' . $request->name . '%')
                  ->orWhere('users.kana', 'like', '%' . $request->name . '%')
                  ->orWhere('orders.ship_name', 'like', '%' . $request->name . '%');
            });
        }
        if ($request->email != '') {
            $query->where('users.email', 'like', '%' . $request->email . '%');
        }
        if ($request->status != '') {
            $query->where('orders.status', $request->status);
        }
        if ($request->type == 'subscription') {
            $query->whereNotNull('orders.subscription_id');
        } elseif ($request->type == 'normal') {
            $query->whereNull('orders.subscription_id');
        }
        // 2021/03 北海道・沖縄の注文だけ（物流からの依頼）
        if ($request->remote == '1') {
            $query->where(function ($q) {
                $q->where('orders.ship_address', 'like', '北海道%')
                  ->orWhere('orders.ship_address', 'like', '沖縄県%');
            });
        }
        if ($request->date_from != '') {
            $query->where('orders.ordered_at', '>=', $request->date_from . ' 00:00:00');
        }
        if ($request->date_to != '') {
            $query->where('orders.ordered_at', '<=', $request->date_to . ' 23:59:59');
        }
        return $query;
    }
}

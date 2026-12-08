<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\User;
use App\Product;
use App\Order;
use App\OrderItem;
use App\PointHistory;
use App\Subscription;
use App\SubscriptionCycle;
use App\Mail\OrderCompleted;

class CreateSubscriptionOrders extends Command
{
    protected $signature = 'subscription:create-orders';

    protected $description = '次回お届け日が近い定期コースから受注を作る（毎日 3:00）';

    public function handle()
    {
        // お届け日の5日前に受注を作る
        $targetDate = now()->addDays(5)->format('Y-m-d');

        $rows = DB::select("select * from subscriptions where canceled_at is null and next_delivery_date <= '" . $targetDate . "' order by id");
        $this->info('対象：' . count($rows) . '件（お届け日 ' . $targetDate . ' まで）');

        $created = 0;
        $errors = 0;
        foreach ($rows as $row) {
            $subscription = Subscription::find($row->id);
            $user = User::find($subscription->user_id);
            $product = Product::find($subscription->product_id);
            $cycle = SubscriptionCycle::find($subscription->cycle_id);

            if (!$user || !$product) {
                Log::error('定期の受注：会員か商品がない', ['subscription_id' => $subscription->id]);
                $errors++;
                continue;
            }

            // 在庫
            if ($product->stock < $subscription->quantity) {
                Log::error('定期の受注：在庫不足', ['subscription_id' => $subscription->id, 'product_id' => $product->id]);
                $this->error('在庫不足 subscription_id=' . $subscription->id);
                $errors++;
                continue;
            }

            // 金額の計算（定期は10%オフ）
            $price = floor($product->price * 0.9);
            $subtotal = $price * $subscription->quantity;
            // $shipping = $subtotal >= 5000 ? 0 : 500;
            $shipping = 0; // 2021/09 定期は送料無料
            $codFee = $subscription->payment_method == 'cod' ? 330 : 0;
            $total = $subtotal + $shipping + $codFee;
            $earnPoints = floor($subtotal * 0.01);

            // 決済（ダミー。保存したカードで継続課金）
            if ($subscription->payment_method == 'card') {
                if (strpos($subscription->card_number, '4000') === 0) {
                    Log::error('定期の受注：決済失敗', ['subscription_id' => $subscription->id]);
                    $this->error('決済失敗 subscription_id=' . $subscription->id);
                    $errors++;
                    continue;
                }
            }

            $order = new Order();
            $order->order_no = now()->format('YmdHis') . rand(100, 999);
            $order->user_id = $user->id;
            $order->subscription_id = $subscription->id;
            $order->status = 'new';
            $order->payment_method = $subscription->payment_method;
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
            $order->delivery_date = $subscription->next_delivery_date;
            $order->ordered_at = now()->format('Y-m-d H:i:s');
            $order->save();

            $item = new OrderItem();
            $item->order_id = $order->id;
            $item->product_id = $product->id;
            $item->product_name = $product->name . '（定期）';
            $item->price = $price;
            $item->quantity = $subscription->quantity;
            $item->amount = $subtotal;
            $item->save();

            $product->stock = $product->stock - $subscription->quantity;
            $product->save();

            $items = [$item];

            // 2022/04 定期3回目のお届けに健康習慣ブックをプレゼント（担当:山本）
            if ($subscription->delivered_count + 1 == 3) {
                $gift = Product::where('code', 'HB-901')->first();
                if ($gift && $gift->stock > 0) {
                    $giftItem = new OrderItem();
                    $giftItem->order_id = $order->id;
                    $giftItem->product_id = $gift->id;
                    $giftItem->product_name = '【3回目プレゼント】' . $gift->name;
                    $giftItem->price = 0;
                    $giftItem->quantity = 1;
                    $giftItem->amount = 0;
                    $giftItem->save();
                    $items[] = $giftItem;

                    $gift->stock = $gift->stock - 1;
                    $gift->save();
                } else {
                    Log::warning('3回目プレゼントの在庫なし', ['subscription_id' => $subscription->id]);
                }
            }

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

            // 次回のお届け日
            $next = Carbon::parse($subscription->next_delivery_date);
            if ($cycle->months) {
                $next = $next->addMonths($cycle->months);
            } else {
                $next = $next->addDays($cycle->days);
            }
            $subscription->next_delivery_date = $next->format('Y-m-d');
            $subscription->delivered_count = $subscription->delivered_count + 1;
            $subscription->save();

            Mail::to($user->email)->send(new OrderCompleted($order, $items, $user));

            $this->info('受注 ' . $order->order_no . '（subscription_id=' . $subscription->id . '・' . $subscription->delivered_count . '回目）');
            $created++;
        }

        $this->info('作成：' . $created . '件　エラー：' . $errors . '件');
    }
}

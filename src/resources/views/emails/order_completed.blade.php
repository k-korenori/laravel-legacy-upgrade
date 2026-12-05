{{ $user->name }} 様

ひびストアをご利用いただき、ありがとうございます。
以下の内容でご注文を承りました。

■注文番号：{{ $order->order_no }}
■注文日時：{{ $order->ordered_at }}

@if ($order->delivery_date)
■お届け予定日：{{ $order->delivery_date }}（定期のお届け）
@endif

■ご注文の商品
@foreach ($items as $item)
・{{ $item->product_name }}　{{ number_format($item->price) }}円 × {{ $item->quantity }}　＝ {{ number_format($item->amount) }}円
@endforeach

商品の合計：{{ number_format($order->subtotal) }}円
送料：{{ number_format($order->shipping_fee) }}円
@if ($order->cod_fee > 0)
代引き手数料：{{ number_format($order->cod_fee) }}円
@endif
@if ($order->points_used > 0)
ポイントのご利用：-{{ number_format($order->points_used) }}円
@endif
お支払いの合計：{{ number_format($order->total) }}円（{{ $order->payment_method == 'card' ? 'クレジットカード' : '代金引換' }}）

■お届け先
{{ $order->ship_name }} 様
〒{{ $order->ship_zip }} {{ $order->ship_address }}
{{ $order->ship_tel }}

■今回の付与ポイント：{{ number_format($order->points_earned) }}pt

------------------------------
ひびストア
https://hibi.example/
------------------------------

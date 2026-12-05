@extends('layouts.app')

@section('content')
<h1>ご注文の詳細</h1>
<p>注文番号：{{ $order->order_no }}　注文日：{{ $order->ordered_at }}@if ($order->subscription_id)　（定期のお届け）@endif</p>
@if ($order->delivery_date)<p>お届け予定日：{{ $order->delivery_date }}</p>@endif
<p>付与ポイント：{{ number_format($order->points_earned) }}pt</p>

<table>
  <tr><th>商品</th><th>単価</th><th>数量</th><th>小計</th></tr>
  @foreach ($items as $item)
  <tr>
    <td>{{ $item->product_name }}</td>
    <td>{{ number_format($item->price) }}円</td>
    <td>{{ $item->quantity }}</td>
    <td>{{ number_format($item->amount) }}円</td>
  </tr>
  @endforeach
</table>

<p>商品の合計：{{ number_format($order->subtotal) }}円<br>
送料：{{ number_format($order->shipping_fee) }}円<br>
@if ($order->cod_fee > 0)代引き手数料：{{ number_format($order->cod_fee) }}円<br>@endif
@if ($order->points_used > 0)ポイントのご利用：-{{ number_format($order->points_used) }}円<br>@endif
<strong>お支払いの合計：{{ number_format($order->total) }}円</strong>（{{ $order->payment_method == 'card' ? 'クレジットカード' : '代金引換' }}）</p>

<h2>お届け先</h2>
<p>{{ $order->ship_name }} 様<br>〒{{ $order->ship_zip }} {{ $order->ship_address }}<br>{{ $order->ship_tel }}</p>

@if ($order->note)
<h2>備考</h2>
<p>{!! nl2br($order->note) !!}</p>
@endif

<p><a href="/mypage">マイページへ戻る</a></p>
@endsection

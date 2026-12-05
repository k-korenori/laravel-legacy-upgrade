@extends('admin.layout')

@section('content')
<h1>注文の詳細：{{ $order->order_no }}</h1>
<p>注文日時：{{ $order->ordered_at }}　種別：{{ $order->subscription_id ? '定期（定期ID ' . $order->subscription_id . '）' : '通常' }}
@if ($order->delivery_date)　お届け予定日：{{ $order->delivery_date }}@endif</p>
<p>会員：@if ($user)<a href="/admin/customers/{{ $user->id }}">{{ $user->name }}</a>（{{ $user->email }}）@else 退会済み @endif</p>

<form method="post" action="/admin/orders/{{ $order->id }}/status">
  @csrf
  状態：
  <select name="status">
    <option value="new" @if($order->status == 'new') selected @endif>受付</option>
    <option value="shipped" @if($order->status == 'shipped') selected @endif>発送済み</option>
    <option value="canceled" @if($order->status == 'canceled') selected @endif>キャンセル</option>
  </select>
  <button type="submit">変更する</button>
</form>

<h2>商品</h2>
<table>
  <tr><th>商品</th><th>単価</th><th>数量</th><th>小計</th></tr>
  @foreach ($items as $item)
  <tr><td>{{ $item->product_name }}</td><td>{{ number_format($item->price) }}円</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->amount) }}円</td></tr>
  @endforeach
</table>
<p>商品の合計 {{ number_format($order->subtotal) }}円 ／ 送料 {{ number_format($order->shipping_fee) }}円 ／ 代引き手数料 {{ number_format($order->cod_fee) }}円 ／ 利用ポイント {{ number_format($order->points_used) }}pt<br>
<strong>合計 {{ number_format($order->total) }}円</strong>（{{ $order->payment_method == 'card' ? 'カード' : '代引き' }}）　付与ポイント {{ number_format($order->points_earned) }}pt</p>

<h2>お届け先</h2>
<p>{{ $order->ship_name }} 様　〒{{ $order->ship_zip }} {{ $order->ship_address }}　{{ $order->ship_tel }}</p>

<h2>備考</h2>
<p>{!! nl2br($order->note) !!}</p>

<p><a href="/admin/orders">一覧へ戻る</a></p>
@endsection

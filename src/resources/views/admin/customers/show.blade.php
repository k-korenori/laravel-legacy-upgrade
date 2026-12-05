@extends('admin.layout')

@section('content')
<h1>顧客の詳細：{{ $customer->name }}（ID {{ $customer->id }}）</h1>
<table>
  <tr><th>フリガナ</th><td>{{ $customer->kana }}</td><th>メール</th><td>{{ $customer->email }}</td></tr>
  <tr><th>住所</th><td>〒{{ $customer->zip }} {{ $customer->address }}</td><th>電話</th><td>{{ $customer->tel }}</td></tr>
  <tr><th>ポイント</th><td>{{ number_format($customer->points) }}pt</td><th>登録日</th><td>{{ $customer->created_at }}</td></tr>
</table>

<h2>定期コース</h2>
@if (count($subscriptions) == 0)
  <p>なし</p>
@else
<table>
  <tr><th>ID</th><th>商品</th><th>受け取った回数</th><th>支払い</th><th>変更（次回お届け日・周期・数量）</th><th>解約</th></tr>
  @foreach ($subscriptions as $s)
  <tr>
    <td>{{ $s->id }}</td>
    <td>{{ $s->product->name }}</td>
    <td>{{ $s->delivered_count }}回</td>
    <td>{{ $s->payment_method == 'card' ? 'カード' : '代引き' }}</td>
    @if ($s->canceled_at)
      <td colspan="2">解約済み（{{ $s->canceled_at }}）</td>
    @else
    <td>
      <form method="post" action="/admin/subscriptions/{{ $s->id }}">
        @csrf
        <input type="date" name="next_delivery_date" value="{{ $s->next_delivery_date }}">
        <select name="cycle_id">
          @foreach ($cycles as $cycle)
            <option value="{{ $cycle->id }}" @if($s->cycle_id == $cycle->id) selected @endif>{{ $cycle->name }}</option>
          @endforeach
        </select>
        <input type="number" name="quantity" value="{{ $s->quantity }}" min="1" max="10" style="width:45px">
        <button type="submit">変更</button>
      </form>
    </td>
    <td><a href="/admin/subscriptions/{{ $s->id }}/cancel" onclick="return confirm('解約しますか？')">解約する</a></td>
    @endif
  </tr>
  @endforeach
</table>
@endif

<h2>注文</h2>
<table>
  <tr><th>注文番号</th><th>注文日時</th><th>種別</th><th>合計</th><th>状態</th></tr>
  @foreach ($orders as $order)
  <tr>
    <td><a href="/admin/orders/{{ $order->id }}">{{ $order->order_no }}</a></td>
    <td>{{ $order->ordered_at }}</td>
    <td>{{ $order->subscription_id ? '定期' : '通常' }}</td>
    <td>{{ number_format($order->total) }}円</td>
    <td>{{ $order->status }}</td>
  </tr>
  @endforeach
</table>

<h2>ポイントの履歴（新しい20件）</h2>
<table>
  <tr><th>日時</th><th>内容</th><th>ポイント</th></tr>
  @foreach ($histories as $h)
  <tr><td>{{ $h->created_at }}</td><td>{{ $h->reason }}</td><td>{{ $h->points }}</td></tr>
  @endforeach
</table>
@endsection

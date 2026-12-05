@extends('admin.layout')

@section('content')
<h1>注文一覧</h1>
<form method="get" action="/admin/orders" class="search">
  注文番号 <input type="text" name="order_no" value="{{ $req['order_no'] ?? '' }}" size="18">
  名前 <input type="text" name="name" value="{{ $req['name'] ?? '' }}" size="12">
  メール <input type="text" name="email" value="{{ $req['email'] ?? '' }}" size="16">
  状態 <select name="status">
    <option value="">すべて</option>
    <option value="new" @if(($req['status'] ?? '') == 'new') selected @endif>受付</option>
    <option value="shipped" @if(($req['status'] ?? '') == 'shipped') selected @endif>発送済み</option>
    <option value="canceled" @if(($req['status'] ?? '') == 'canceled') selected @endif>キャンセル</option>
  </select>
  種別 <select name="type">
    <option value="">すべて</option>
    <option value="normal" @if(($req['type'] ?? '') == 'normal') selected @endif>通常</option>
    <option value="subscription" @if(($req['type'] ?? '') == 'subscription') selected @endif>定期</option>
  </select>
  <br>注文日 <input type="date" name="date_from" value="{{ $req['date_from'] ?? '' }}"> 〜 <input type="date" name="date_to" value="{{ $req['date_to'] ?? '' }}">
  <button type="submit">検索</button>
  <a href="/admin/orders/csv?{{ http_build_query($req) }}">この条件で CSV を書き出す</a>
</form>

<p>{{ $orders->total() }}件</p>
<table>
  <tr><th>注文番号</th><th>注文日時</th><th>種別</th><th>会員</th><th>合計</th><th>支払い</th><th>状態</th></tr>
  @foreach ($orders as $order)
  <tr>
    <td><a href="/admin/orders/{{ $order->id }}">{{ $order->order_no }}</a></td>
    <td>{{ $order->ordered_at }}</td>
    <td>{{ $order->subscription_id ? '定期' : '通常' }}</td>
    <td><a href="/admin/customers/{{ $order->user_id }}">{{ $order->user->name }}</a></td>
    <td>{{ number_format($order->total) }}円</td>
    <td>{{ $order->payment_method == 'card' ? 'カード' : '代引き' }}</td>
    <td>
      @if ($order->status == 'new') 受付
      @elseif ($order->status == 'shipped') 発送済み
      @elseif ($order->status == 'canceled') <span style="color:#b00">キャンセル</span>
      @endif
    </td>
  </tr>
  @endforeach
</table>
{{ $orders->appends($req)->links() }}
@endsection

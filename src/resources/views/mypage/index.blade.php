@extends('layouts.app')

@section('content')
<h1>マイページ</h1>
<p>{{ $user->name }} 様　保有ポイント：{{ number_format($user->points) }}pt　</p>
<p><a href="/mypage/subscriptions">定期コース</a>　<a href="/mypage/points">ポイントの履歴</a>　<a href="/mypage/edit">会員情報の変更</a></p>

<h2>ご注文の履歴</h2>
@if (count($orders) == 0)
  <p>まだご注文はありません。</p>
@else
<table>
  <tr><th>注文番号</th><th>注文日</th><th>点数</th><th>合計</th><th>状態</th><th></th></tr>
  @foreach ($orders as $order)
  <tr>
    <td>{{ $order->order_no }}</td>
    <td>{{ $order->ordered_at }}</td>
    <td>{{ $order->item_count }}</td>
    <td>{{ number_format($order->total) }}円</td>
    <td>
      @if ($order->status == 'new') 受付
      @elseif ($order->status == 'shipped') 発送済み
      @elseif ($order->status == 'canceled') キャンセル
      @endif
    </td>
    <td><a href="/mypage/orders/{{ $order->id }}">詳細</a></td>
  </tr>
  @endforeach
</table>
@endif
@endsection

@extends('layouts.app')

@section('content')
<h1>定期コース</h1>
@if (count($subscriptions) == 0)
  <p>お申し込み中の定期コースはありません。</p>
@else
<table>
  <tr><th>商品</th><th>数量</th><th>周期</th><th>受け取った回数</th><th>次回お届け日</th><th>お支払い</th><th></th></tr>
  @foreach ($subscriptions as $s)
  <tr>
    <td>{{ $s->product->name }}</td>
    <td>{{ $s->quantity }}</td>
    <td>{{ $s->cycle->name }}</td>
    <td>{{ $s->delivered_count }}回
      @if (!$s->canceled_at && $s->delivered_count < 3)<br><span style="color:#e0563a;font-size:12px">あと{{ 3 - $s->delivered_count }}回で健康習慣ブックをプレゼント</span>@endif
    </td>
    <td>@if ($s->canceled_at) - @else {{ $s->next_delivery_date }} @endif</td>
    <td>@if ($s->payment_method == 'card') カード（下4桁 {{ substr($s->card_number, -4) }}）@else 代金引換 @endif</td>
    <td>
      @if ($s->canceled_at)
        解約済み（{{ substr($s->canceled_at, 0, 10) }}）
      @else
        <form method="post" action="/mypage/subscriptions/skip" style="display:inline">
          @csrf
          <input type="hidden" name="subscription_id" value="{{ $s->id }}">
          <button type="submit">次回をスキップ</button>
        </form>
        <form method="post" action="/mypage/subscriptions/cancel" style="display:inline" onsubmit="return confirm('解約しますか？')">
          @csrf
          <input type="hidden" name="subscription_id" value="{{ $s->id }}">
          <button type="submit">解約</button>
        </form>
      @endif
    </td>
  </tr>
  @endforeach
</table>
@endif
<p><a href="/mypage">マイページへ戻る</a></p>
@endsection

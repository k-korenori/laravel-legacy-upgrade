@extends('layouts.app')

@section('content')
<h1>ポイントの履歴</h1>
<p>保有ポイント：<strong>{{ number_format($user->points) }}pt</strong>（最後のご購入から1年で失効します）</p>
@if (count($histories) == 0)
  <p>履歴はありません。</p>
@else
<table>
  <tr><th>日時</th><th>内容</th><th>ポイント</th></tr>
  @foreach ($histories as $h)
  <tr>
    <td>{{ $h->created_at }}</td>
    <td>{{ $h->reason }}</td>
    <td>{{ $h->points > 0 ? '+' : '' }}{{ number_format($h->points) }}pt</td>
  </tr>
  @endforeach
</table>
@endif
<p><a href="/mypage">マイページへ戻る</a></p>
@endsection

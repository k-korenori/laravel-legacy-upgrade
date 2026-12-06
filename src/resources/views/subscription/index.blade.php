@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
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
        <button type="button" class="change-toggle" data-id="{{ $s->id }}">お届け日・周期の変更</button>
        @if (($s->product_id == 1 || $s->product_id == 3) && $s->delivered_count < 3)
          {{-- 2023/02 3回目まで解約できない --}}
          <span style="font-size:12px">解約はお電話で</span>
        @else
        <form method="post" action="/mypage/subscriptions/cancel" style="display:inline" class="cancel-form">
          @csrf
          <input type="hidden" name="subscription_id" value="{{ $s->id }}">
          <button type="submit">解約</button>
        </form>
        @endif
      @endif
    </td>
  </tr>
  @if (!$s->canceled_at)
  <tr class="change-row" id="change-{{ $s->id }}" style="display:none">
    <td colspan="7">
      <form method="post" action="/mypage/subscriptions/change">
        @csrf
        <input type="hidden" name="subscription_id" value="{{ $s->id }}">
        次回お届け日 <input type="text" name="next_delivery_date" class="datepicker" value="{{ $s->next_delivery_date }}" readonly>
        周期 <select name="cycle_id">
          @foreach ($cycles as $cycle)
            <option value="{{ $cycle->id }}" @if($s->cycle_id == $cycle->id) selected @endif>{{ $cycle->name }}</option>
          @endforeach
        </select>
        <button type="submit">変更する</button>
        <span style="font-size:12px">※お届け日は10日後〜60日後の間で選べます</span>
      </form>
    </td>
  </tr>
  @endif
  @endforeach
</table>
@endif
<p><a href="/mypage">マイページへ戻る</a></p>
@endsection

@section('script')
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
<script>
// 2023/02 お届け日の変更（カレンダー）と、解約の引き止め
$(function () {
    $('.datepicker').datepicker({
        dateFormat: 'yy-mm-dd',
        minDate: 10,
        maxDate: 60
    });
    $('.change-toggle').click(function () {
        $('#change-' + $(this).data('id')).toggle();
    });
    $('.cancel-form').on('submit', function () {
        if (!confirm('お届けの周期を変えたり、次回をスキップしたりもできます。それでも解約しますか？')) {
            $(this).find('button[type=submit]').prop('disabled', false);
            return false;
        }
    });
});
</script>
@endsection

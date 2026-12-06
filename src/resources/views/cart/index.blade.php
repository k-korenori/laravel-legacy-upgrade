@extends('layouts.app')

@section('content')
<h1>カート</h1>
@if ($campaign)
<div class="campaign">
  🌸 春の青汁キャンペーン実施中！青汁・乳酸菌をお買い上げで、シェイカーをプレゼント
  <span id="campaign-countdown"></span>
  @if ($campaignGift)<br><strong>このご注文にはシェイカーが付きます</strong>@endif
</div>
@endif
@if ($summer)
<div class="campaign" style="background:#e3f2fd;border-color:#64a7e0">
  🍹 夏の黒酢キャンペーン！黒酢カプセルをお買い上げで、レシピ本をプレゼント
  @if ($summerGift)<br><strong>このご注文にはレシピ本が付きます</strong>@endif
  <br><span style="font-size:12px">※ほかのキャンペーンと重なる場合、おまけが1つになることがあります</span>
</div>
@endif
@if (count($carts) == 0)
  <p>カートに商品がありません。<a href="/">買い物を続ける</a></p>
@else
<table>
  <tr><th>商品</th><th>単価</th><th>数量</th><th>小計</th><th></th></tr>
  @foreach ($carts as $cart)
  <tr>
    <td>{{ $cart->product->name }}</td>
    <td>{{ number_format($cart->price) }}円</td>
    <td>
      <form method="post" action="/cart/update" style="display:inline">
        @csrf
        <input type="hidden" name="cart_id" value="{{ $cart->id }}">
        <input type="number" name="quantity" value="{{ $cart->quantity }}" min="0" max="10" style="width:50px">
        <button type="submit">変更</button>
      </form>
    </td>
    <td>{{ number_format($cart->price * $cart->quantity) }}円</td>
    <td>
      <form method="post" action="/cart/delete" style="display:inline">
        @csrf
        <input type="hidden" name="cart_id" value="{{ $cart->id }}">
        <button type="submit">削除</button>
      </form>
    </td>
  </tr>
  @endforeach
</table>
<p>商品の合計：{{ number_format($subtotal) }}円<br>
送料：{{ number_format($shipping) }}円（5,000円以上で送料無料）</p>
<p><a href="/order/confirm"><button type="button">注文手続きへ</button></a>　<a href="/">買い物を続ける</a></p>
@endif
@endsection

@section('script')
<script>
// キャンペーン終了までのカウントダウン
var campaignEnd = new Date('2020/05/31 23:59:59');
function countdown() {
    var diff = campaignEnd - new Date();
    if (diff < 0) {
        $('#campaign-countdown').hide();
        return;
    }
    var days = Math.floor(diff / 86400000);
    $('#campaign-countdown').text('（終了まであと' + days + '日）');
}
$(function () {
    countdown();
    setInterval(countdown, 60000);
});
</script>
@endsection

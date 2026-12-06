@extends('layouts.app')

@section('content')
<h1>定期コースのお申し込み</h1>
<p><strong>{{ $product->name }}</strong></p>
<p>通常価格 {{ number_format($product->price) }}円 → <strong>定期価格 {{ number_format($price) }}円</strong>（10%オフ）</p>
@if ($firstPrice != $price)
<div class="campaign">初回はお試し価格 <strong>{{ number_format($firstPrice) }}円</strong>！ 2回目から {{ number_format($price) }}円（10%オフ）<br>定期コースは<strong>送料無料</strong>です（北海道・沖縄も）</div>
@else
<div class="campaign">定期コースは<strong>送料無料</strong>です（北海道・沖縄も）</div>
@endif
<p id="price-preview"></p>
<p>今日、初回分のご注文を承ります。2回目以降は、お届けの周期ごとに自動でお届けします。</p>

<form method="post" action="/subscription">
  @csrf
  <input type="hidden" name="product_id" value="{{ $product->id }}">

  <label>お届けの周期
    <select name="cycle_id">
      @foreach ($cycles as $cycle)
        <option value="{{ $cycle->id }}" @if(old('cycle_id') == $cycle->id) selected @endif>{{ $cycle->name }}</option>
      @endforeach
    </select>
  </label>
  <label>数量 <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="10"></label>

  <h2>お届け先</h2>
  <p>{{ $user->name }} 様<br>〒{{ $user->zip }} {{ $user->address }}<br>{{ $user->tel }}</p>
  <p>（お届け先は会員情報の住所になります）</p>

  <h2>お支払い方法</h2>
  <label><input type="radio" name="payment_method" value="card" @if(old('payment_method', 'card') == 'card') checked @endif> クレジットカード</label>
  <label>カード番号（ダミー。4000 で始まると失敗） <input type="text" name="card_number" value=""></label>
  <label><input type="radio" name="payment_method" value="cod" @if(old('payment_method') == 'cod') checked @endif> 代金引換（毎回 手数料330円）</label>

  <p><button type="submit">定期コースを申し込む</button></p>
</form>
@endsection

@section('script')
<script>
// 2021/09 数量を変えたら、初回と2回目からの金額を出す
var firstPrice = {{ $firstPrice }};
var price = {{ $price }};
function preview() {
    var q = parseInt($('input[name=quantity]').val()) || 1;
    var cod = $('input[name=payment_method]:checked').val() == 'cod' ? 330 : 0;
    $('#price-preview').html('初回のお支払い：<strong>' + (firstPrice * q + cod).toLocaleString() + '円</strong>　2回目から：' + (price * q + cod).toLocaleString() + '円（送料無料）');
}
$(function () {
    preview();
    $('input[name=quantity], input[name=payment_method]').on('change keyup', preview);
});
</script>
@endsection

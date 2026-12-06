@extends('layouts.app')

@section('title', $product->name . '｜ひびストア')

@section('content')
<h1>{{ $product->name }}
@if ($product->id == 1 || $product->id == 3)<span class="badge">春のキャンペーン対象</span>@endif
@if ($product->id == 2)<span class="badge" style="background:#3a7dc4">夏のキャンペーン対象</span>@endif
</h1>
<p>商品コード：{{ $product->code }}</p>
<p>{{ $product->description }}</p>
<p><strong>{{ number_format($product->price) }}円（税込）</strong></p>
@if ($product->id == 4)
<p style="color:#e0563a">※お試しセットはお一人様1回限りです</p>
@endif

@if ($product->stock > 0)
<form method="post" action="/cart/add">
  @csrf
  <input type="hidden" name="product_id" value="{{ $product->id }}">
  <input type="hidden" name="price" value="{{ $product->price }}">
  数量：<input type="number" name="quantity" value="1" min="1" max="10">
  <button type="submit">カートに入れる</button>
</form>
@if ($product->can_subscribe == 1)
<p><a href="/subscription/{{ $product->id }}">定期コースで申し込む（10%オフ：{{ number_format(floor($product->price * 0.9)) }}円）</a></p>
@endif
@else
<p style="color:#b00">在庫切れです</p>
@endif
@endsection

@section('script')
@if ($product->id == 4)
<script>
var trialBought = {{ $trialBought ? 'true' : 'false' }};
$(function () {
    if (trialBought) {
        $('input[name=quantity]').prop('disabled', true);
    }
    $('form[action="/cart/add"]').on('submit', function () {
        if (trialBought) {
            alert('お試しセットはお一人様1回限りです。本商品をお求めください。');
            return false;
        }
        $('input[name=quantity]').val(1);
    });
});
</script>
@endif
@endsection

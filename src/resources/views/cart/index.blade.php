@extends('layouts.app')

@section('content')
<h1>カート</h1>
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

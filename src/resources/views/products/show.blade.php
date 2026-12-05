@extends('layouts.app')

@section('title', $product->name . '｜ひびストア')

@section('content')
<h1>{{ $product->name }}</h1>
<p>商品コード：{{ $product->code }}</p>
<p>{{ $product->description }}</p>
<p><strong>{{ number_format($product->price) }}円（税込）</strong></p>

@if ($product->stock > 0)
<form method="post" action="/cart/add">
  @csrf
  <input type="hidden" name="product_id" value="{{ $product->id }}">
  <input type="hidden" name="price" value="{{ $product->price }}">
  数量：<input type="number" name="quantity" value="1" min="1" max="10">
  <button type="submit">カートに入れる</button>
</form>
@else
<p style="color:#b00">在庫切れです</p>
@endif
@endsection

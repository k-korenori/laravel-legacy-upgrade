@extends('layouts.app')

@section('content')
<form method="get" action="/">
  <input type="text" name="keyword" value="{{ $keyword }}" placeholder="商品を探す">
  <select name="sort">
    <option value="new" @if($sort == 'new') selected @endif>新しい順</option>
    <option value="price_asc" @if($sort == 'price_asc') selected @endif>安い順</option>
    <option value="price_desc" @if($sort == 'price_desc') selected @endif>高い順</option>
  </select>
  <button type="submit">検索</button>
</form>

@if ($keyword != '')
  <p>「{{ $keyword }}」の検索結果：{{ count($products) }}件</p>
@endif

<div class="products">
@foreach ($products as $product)
  <div class="product">
    <a href="/products/{{ $product->id }}"><strong>{{ $product->name }}</strong></a>
    <p>{{ number_format($product->price) }}円（税込）</p>
    @if ($product->can_subscribe == 1)<p>定期コースあり</p>@endif
    @if ($product->stock <= 0)<p style="color:#b00">在庫切れ</p>@endif
  </div>
@endforeach
</div>
@endsection

@extends('layouts.app')

@section('content')
<h1>ご注文の確認</h1>
<table>
  <tr><th>商品</th><th>単価</th><th>数量</th><th>小計</th></tr>
  @foreach ($carts as $cart)
  <tr>
    <td>{{ $cart->product->name }}</td>
    <td>{{ number_format($cart->price) }}円</td>
    <td>{{ $cart->quantity }}</td>
    <td>{{ number_format($cart->price * $cart->quantity) }}円</td>
  </tr>
  @endforeach
</table>
<p>商品の合計：{{ number_format($subtotal) }}円<br>送料：<span id="shipping">{{ number_format($shipping) }}</span>円<span id="shipping-note"></span></p>

<form method="post" action="/order/complete">
  @csrf
  <h2>お届け先</h2>
  <label>お名前 <input type="text" name="ship_name" value="{{ old('ship_name', $user->name) }}"></label>
  <label>郵便番号 <input type="text" name="ship_zip" value="{{ old('ship_zip', $user->zip) }}"></label>
  <label>住所 <input type="text" name="ship_address" value="{{ old('ship_address', $user->address) }}"></label>
  <label>電話番号 <input type="text" name="ship_tel" value="{{ old('ship_tel', $user->tel) }}"></label>

  <h2>お支払い方法</h2>
  <label><input type="radio" name="payment_method" value="card" @if(old('payment_method', 'card') == 'card') checked @endif> クレジットカード</label>
  <label>カード番号（ダミー。4000 で始まると失敗） <input type="text" name="card_number" value=""></label>
  <label><input type="radio" name="payment_method" value="cod" @if(old('payment_method') == 'cod') checked @endif> 代金引換（手数料330円）</label>

  <h2>ポイント</h2>
  <p>保有ポイント：{{ number_format($user->points) }}pt</p>
  <label>使うポイント <input type="text" name="use_points" value="{{ old('use_points', 0) }}" style="width:80px"> pt</label>

  <h2>備考</h2>
  <textarea name="note" rows="3">{{ old('note') }}</textarea>

  <p><button type="submit">注文を確定する</button></p>
</form>
@endsection

@section('script')
<script>
// 2021/03 お届け先の住所を変えたら送料を出し直す
var subtotal = {{ $subtotal }};
$(function () {
    $('input[name=ship_address]').on('change keyup', function () {
        var address = $(this).val();
        var shipping = subtotal >= 5000 ? 0 : 500;
        var note = '';
        if (address.indexOf('北海道') == 0) {
            shipping = 1000;
            note = '（北海道は別料金）';
        } else if (address.indexOf('沖縄') == 0) {
            shipping = 1200;
            note = '（沖縄は別料金）';
        }
        $('#shipping').text(shipping.toLocaleString());
        $('#shipping-note').text(note);
    });
});
</script>
@endsection

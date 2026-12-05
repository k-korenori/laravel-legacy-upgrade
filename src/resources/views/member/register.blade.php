@extends('layouts.app')

@section('content')
<h1>会員登録</h1>
<form method="post" action="/register">
  @csrf
  <label>お名前 <input type="text" name="name" value="{{ old('name') }}"></label>
  <label>フリガナ <input type="text" name="kana" value="{{ old('kana') }}"></label>
  <label>メールアドレス <input type="email" name="email" value="{{ old('email') }}"></label>
  <label>パスワード（8文字以上） <input type="password" name="password"></label>
  <label>パスワード（確認） <input type="password" name="password_confirmation"></label>
  <label>郵便番号 <input type="text" name="zip" value="{{ old('zip') }}"></label>
  <label>住所 <input type="text" name="address" value="{{ old('address') }}"></label>
  <label>電話番号 <input type="text" name="tel" value="{{ old('tel') }}"></label>
  <p><button type="submit">登録する</button></p>
</form>
@endsection

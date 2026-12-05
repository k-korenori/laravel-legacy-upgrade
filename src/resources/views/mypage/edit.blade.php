@extends('layouts.app')

@section('content')
<h1>会員情報の変更</h1>
<form method="post" action="/mypage/edit">
  @csrf
  <label>お名前 <input type="text" name="name" value="{{ old('name', $user->name) }}"></label>
  <label>フリガナ <input type="text" name="kana" value="{{ old('kana', $user->kana) }}"></label>
  <label>メールアドレス <input type="email" name="email" value="{{ old('email', $user->email) }}"></label>
  <label>郵便番号 <input type="text" name="zip" value="{{ old('zip', $user->zip) }}"></label>
  <label>住所 <input type="text" name="address" value="{{ old('address', $user->address) }}"></label>
  <label>電話番号 <input type="text" name="tel" value="{{ old('tel', $user->tel) }}"></label>
  <p><button type="submit">変更する</button></p>
</form>
@endsection

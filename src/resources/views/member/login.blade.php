@extends('layouts.app')

@section('content')
<h1>ログイン</h1>
<form method="post" action="/login">
  @csrf
  <label>メールアドレス <input type="email" name="email" value="{{ old('email') }}"></label>
  <label>パスワード <input type="password" name="password"></label>
  <label><input type="checkbox" name="remember"> ログインしたままにする</label>
  <p><button type="submit">ログイン</button></p>
</form>
<p><a href="/register">はじめての方は会員登録</a></p>
@endsection

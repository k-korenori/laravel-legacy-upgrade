@extends('admin.layout')

@section('content')
<h1>管理画面ログイン</h1>
<form method="post" action="/admin/login">
  @csrf
  <p>ログインID <input type="text" name="login_id" value="{{ old('login_id') }}"></p>
  <p>パスワード <input type="password" name="password"></p>
  <p><button type="submit">ログイン</button></p>
</form>
@endsection

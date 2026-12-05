@extends('layouts.app')

@section('content')
<h1>ご注文ありがとうございました</h1>
<p>注文番号：{{ $order_no }}</p>
<p>ご登録のメールアドレスに確認のメールをお送りしました。</p>
<p><a href="/mypage">マイページで注文を見る</a>　<a href="/">トップへ</a></p>
@endsection

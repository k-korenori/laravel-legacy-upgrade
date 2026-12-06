<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<title>@yield('title', 'ひびストア')</title>
<style>
body { font-family: sans-serif; margin: 0; color: #333; }
header { background: #3a7d44; color: #fff; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; }
header a { color: #fff; margin-left: 12px; }
main { max-width: 900px; margin: 20px auto; padding: 0 20px; }
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
.message { background: #e6f4e8; padding: 8px; margin-bottom: 12px; }
.error { background: #fdeaea; color: #b00; padding: 8px; margin-bottom: 12px; }
.products { display: flex; flex-wrap: wrap; gap: 12px; }
.product { border: 1px solid #ddd; padding: 12px; width: 260px; }
label { display: block; margin-top: 8px; }
input[type=text], input[type=email], input[type=password], textarea { width: 300px; padding: 4px; }
.campaign { background: #fff4d6; border: 1px solid #e0b84a; padding: 8px; margin-bottom: 12px; }
.badge { background: #e0563a; color: #fff; padding: 1px 6px; font-size: 12px; }
</style>
<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
<script src="/js/common.js"></script>
</head>
<body>
<header>
  <div><a href="/" style="margin:0;font-weight:bold;">ひびストア</a></div>
  <div>
    @if (Auth::check())
      {{ Auth::user()->name }} 様
      <a href="/cart">カート</a>
      <a href="/mypage">マイページ</a>
      <form method="post" action="/logout" style="display:inline">@csrf<button type="submit">ログアウト</button></form>
    @else
      <a href="/login">ログイン</a>
      <a href="/register">会員登録</a>
    @endif
  </div>
</header>
<div id="point-day" style="display:none;background:#e0563a;color:#fff;text-align:center;padding:4px">今日はポイント2倍デー！（毎月5・15・25日）</div>
<main>
  @if (session('message'))<div class="message">{{ session('message') }}</div>@endif
  @if (session('error'))<div class="error">{{ session('error') }}</div>@endif
  @if ($errors->any())
    <div class="error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif
  @yield('content')
</main>
@yield('script')
</body>
</html>

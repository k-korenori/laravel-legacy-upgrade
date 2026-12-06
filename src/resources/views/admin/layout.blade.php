<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<title>@yield('title', 'ひびストア 管理画面')</title>
<style>
body { font-family: sans-serif; margin: 0; color: #333; font-size: 14px; }
header { background: #444; color: #fff; padding: 8px 20px; display: flex; justify-content: space-between; align-items: center; }
header a { color: #fff; margin-right: 14px; }
main { padding: 16px 20px; }
table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
th { background: #f2f2f2; }
.message { background: #e6f4e8; padding: 8px; margin-bottom: 12px; }
.error { background: #fdeaea; color: #b00; padding: 8px; margin-bottom: 12px; }
.search { background: #f7f7f7; padding: 10px; margin-bottom: 12px; }
.search input, .search select { margin-right: 8px; }
</style>
<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
</head>
<body>
<header>
  <div>
    <strong style="margin-right:20px">ひびストア 管理画面</strong>
    @if (Auth::guard('admin')->check())
      <a href="/admin/orders">注文</a>
      <a href="/admin/customers">顧客</a>
    @endif
  </div>
  <div>
    @if (Auth::guard('admin')->check())
      {{ Auth::guard('admin')->user()->name }}
      <form method="post" action="/admin/logout" style="display:inline">@csrf<button type="submit">ログアウト</button></form>
    @endif
  </div>
</header>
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

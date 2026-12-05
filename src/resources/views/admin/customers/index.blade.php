@extends('admin.layout')

@section('content')
<h1>顧客一覧</h1>
<form method="get" action="/admin/customers" class="search">
  名前・フリガナ・メール・電話 <input type="text" name="keyword" value="{{ $keyword }}" size="30">
  <button type="submit">検索</button>
</form>
<p>{{ $customers->total() }}件</p>
<table>
  <tr><th>ID</th><th>名前</th><th>フリガナ</th><th>メール</th><th>電話</th><th>ポイント</th><th>登録日</th></tr>
  @foreach ($customers as $c)
  <tr>
    <td>{{ $c->id }}</td>
    <td><a href="/admin/customers/{{ $c->id }}">{{ $c->name }}</a></td>
    <td>{{ $c->kana }}</td>
    <td>{{ $c->email }}</td>
    <td>{{ $c->tel }}</td>
    <td>{{ number_format($c->points) }}</td>
    <td>{{ substr($c->created_at, 0, 10) }}</td>
  </tr>
  @endforeach
</table>
{{ $customers->appends(['keyword' => $keyword])->links() }}
@endsection

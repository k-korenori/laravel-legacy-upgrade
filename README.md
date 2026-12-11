# laravel-legacy-upgrade

[![CI](https://github.com/k-korenori/laravel-legacy-upgrade/actions/workflows/ci.yml/badge.svg)](https://github.com/k-korenori/laravel-legacy-upgrade/actions/workflows/ci.yml)
[![Audit](https://github.com/k-korenori/laravel-legacy-upgrade/actions/workflows/audit.yml/badge.svg)](https://github.com/k-korenori/laravel-legacy-upgrade/actions/workflows/audit.yml)

架空の定期通販「ひびストア」を、**PHP 7.4／Laravel 6 のレガシー**として作り、テストで守りながら AI で最新まで段階的に上げ、コンテナにして AWS に載せるまでの記録。

> 作業中（段2：テストと CI まで終わり。次は段3：段階的なバージョンアップ）。テスト 76本・Larastan レベル 5・composer audit を、push のたびに GitHub Actions で回している（composer audit は毎日も）。

## 動かし方

```bash
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan migrate
```

- アプリ：http://localhost:8080
- メール（Mailpit）：http://localhost:8025

## 記録

- [つまずき集](docs/troubles.md)
- [時間の記録](docs/time-log.md)
- [判断ログ](docs/decision-log.md)

## 記事

1. [AIにレガシーなLaravelを作らせたら読みやすすぎたので、改修の歴史を足してテストを76本書いてもらった](https://qiita.com/k-kore/items/5c62682b97d9541fd054)（Qiita・段1〜2）

## 注意

このリポジトリは学習用に、**わざとサポートの切れた版と、古い書き方**を使っています。本番で使わないでください。

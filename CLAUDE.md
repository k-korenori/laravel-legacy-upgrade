# laravel-legacy-upgrade

架空の定期通販「ひびストア」を、PHP 7.4／Laravel 6 のレガシーとして作り、テストで守りながら段階的に最新の Laravel まで上げ、コンテナにして AWS に載せる学習用のリポジトリ。

## 構成

- `docker-compose.yml`：`app`（PHP 7.4-fpm）・`web`（nginx、:8080）・`db`（MySQL 8、ホストから :33060）・`mail`（Mailpit、:8025）
- `src/`：Laravel のアプリ。artisan・composer は `docker compose exec app …` で動かす（ホストの PHP は使わない）
- `docs/`：`troubles.md`（つまずき集）・`time-log.md`（AI なしの見積もりと実際の時間）・`decision-log.md`（AI の案への判断）

## 進め方

- 段ごとに進める：1 レガシーの再現 → 2 テストと CI → 3 段階的なバージョンアップ → 4 AWS → 5 フロント → 6 まとめ
- 作らせる前に、本人が予想を2〜3行書く。作ったあとは本人が読み、動かし、質問する。**説明できない変更を先へ進めない**
- 詰まったら `docs/troubles.md` に「起きたこと・原因・直し方・学び」で1件ずつ残す。作業の時間は `docs/time-log.md` に
- 段1の「レガシーらしさ」はわざと（ロジックがコントローラーに集まる・テストなし など）。段2以降で直す前提
- コミットのたびに push する。コミットのメールは noreply（このリポジトリのローカル設定）

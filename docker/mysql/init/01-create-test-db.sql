-- テスト用の DB（phpunit.xml が使う）。開発の hibi とは分けて、テストのたびに作り直す
-- このフォルダは、db のボリュームを初めて作るときだけ実行される（すでにある環境では手で同じ SQL を流す）
CREATE DATABASE IF NOT EXISTS hibi_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL ON hibi_test.* TO 'hibi'@'%';

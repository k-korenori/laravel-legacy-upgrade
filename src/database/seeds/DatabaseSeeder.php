<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        DB::table('products')->insert([
            ['code' => 'HB-001', 'name' => 'ひびの青汁 30包', 'description' => '国産大麦若葉の青汁。毎朝1包。', 'price' => 3240, 'stock' => 100, 'can_subscribe' => 1, 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'HB-002', 'name' => 'ひびの黒酢カプセル 60粒', 'description' => '飲みやすいカプセルタイプの黒酢。', 'price' => 2980, 'stock' => 80, 'can_subscribe' => 1, 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'HB-003', 'name' => 'ひびの乳酸菌 30日分', 'description' => '1日1粒の乳酸菌サプリ。', 'price' => 3980, 'stock' => 50, 'can_subscribe' => 1, 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'HB-004', 'name' => 'ひびのお試しセット', 'description' => '青汁・黒酢・乳酸菌の7日分セット。お一人様1回まで。', 'price' => 980, 'stock' => 200, 'can_subscribe' => 0, 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'HB-005', 'name' => 'ひびのシェイカー', 'description' => '青汁用のシェイカー。', 'price' => 550, 'stock' => 30, 'can_subscribe' => 0, 'is_public' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'HB-900', 'name' => '（販売終了）ひびの旧青汁', 'description' => '販売終了品', 'price' => 2800, 'stock' => 0, 'can_subscribe' => 0, 'is_public' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('users')->insert([
            ['name' => '日比 花子', 'kana' => 'ヒビ ハナコ', 'email' => 'hanako@example.com', 'password' => Hash::make('password'), 'zip' => '150-0001', 'address' => '東京都渋谷区神宮前1-1-1', 'tel' => '090-0000-0001', 'points' => 0, 'is_admin' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['name' => '日比 太郎', 'kana' => 'ヒビ タロウ', 'email' => 'taro@example.com', 'password' => Hash::make('password'), 'zip' => '530-0001', 'address' => '大阪府大阪市北区梅田1-1-1', 'tel' => '090-0000-0002', 'points' => 0, 'is_admin' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}

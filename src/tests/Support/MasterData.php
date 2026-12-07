<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * 本番と同じ商品マスタを、同じ ID で入れる。
 *
 * コードが商品 ID を直書きしている（青汁=1・黒酢=2・乳酸菌=3・お試し=4・シェイカー=5）ので、
 * ID がずれるとテストの前提が崩れる。
 * テスト用の DB は migrate で一から作るため、2022・2023 のマイグレーションが入れる非売品（HB-901・902）が
 * 先に 1・2 番を取ってしまう。本番では「シーダー → 後からマイグレーション」の順だったので 7・8 番。
 * そこで、マイグレーションが入れた行をいったん消し、本番の ID のとおりに入れ直す。
 */
class MasterData
{
    public static function seedProducts(): void
    {
        $now = '2026-01-01 00:00:00';
        DB::table('products')->delete();
        DB::table('products')->insert([
            ['id' => 1, 'code' => 'HB-001', 'name' => 'ひびの青汁 30包', 'price' => 3240, 'stock' => 100, 'can_subscribe' => 1, 'is_public' => 1],
            ['id' => 2, 'code' => 'HB-002', 'name' => 'ひびの黒酢カプセル 60粒', 'price' => 2980, 'stock' => 80, 'can_subscribe' => 1, 'is_public' => 1],
            ['id' => 3, 'code' => 'HB-003', 'name' => 'ひびの乳酸菌 30日分', 'price' => 3980, 'stock' => 50, 'can_subscribe' => 1, 'is_public' => 1],
            ['id' => 4, 'code' => 'HB-004', 'name' => 'ひびのお試しセット', 'price' => 980, 'stock' => 200, 'can_subscribe' => 0, 'is_public' => 1],
            ['id' => 5, 'code' => 'HB-005', 'name' => 'ひびのシェイカー', 'price' => 550, 'stock' => 30, 'can_subscribe' => 0, 'is_public' => 1],
            ['id' => 6, 'code' => 'HB-900', 'name' => '（販売終了）ひびの旧青汁', 'price' => 2800, 'stock' => 0, 'can_subscribe' => 0, 'is_public' => 0],
            ['id' => 7, 'code' => 'HB-901', 'name' => 'ひびの健康習慣ブック（非売品）', 'price' => 0, 'stock' => 500, 'can_subscribe' => 0, 'is_public' => 0],
            ['id' => 8, 'code' => 'HB-902', 'name' => '黒酢のかんたんレシピ本（非売品）', 'price' => 0, 'stock' => 300, 'can_subscribe' => 0, 'is_public' => 0],
        ]);
        DB::table('products')->update(['description' => null, 'created_at' => $now, 'updated_at' => $now]);
    }
}

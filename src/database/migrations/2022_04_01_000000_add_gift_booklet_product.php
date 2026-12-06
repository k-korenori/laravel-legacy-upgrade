<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2022/04 定期3回目のプレゼント用の商品（非公開）
class AddGiftBookletProduct extends Migration
{
    public function up()
    {
        DB::table('products')->insert([
            'code' => 'HB-901',
            'name' => 'ひびの健康習慣ブック（非売品）',
            'description' => '定期3回目のお届けに同梱',
            'price' => 0,
            'stock' => 500,
            'can_subscribe' => 0,
            'is_public' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        DB::table('products')->where('code', 'HB-901')->delete();
    }
}

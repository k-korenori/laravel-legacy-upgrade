<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2023/06 夏の黒酢キャンペーンのおまけ（非公開）
class AddRecipeBookProduct extends Migration
{
    public function up()
    {
        DB::table('products')->insert([
            'code' => 'HB-902',
            'name' => '黒酢のかんたんレシピ本（非売品）',
            'description' => '夏の黒酢キャンペーンのおまけ',
            'price' => 0,
            'stock' => 300,
            'can_subscribe' => 0,
            'is_public' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        DB::table('products')->where('code', 'HB-902')->delete();
    }
}

<?php

namespace Tests\Support;

use App\Cart;
use App\User;
use Illuminate\Support\Facades\DB;

/**
 * 注文確定のテストで共通に使う手順（ユーザーを作る・カートに入れる・確定する）
 */
trait OrderHelpers
{
    private function makeUser(array $attrs = []): User
    {
        // ファクトリーは Laravel の初期のまま（後から足したプロフィールの列がない）ので、会員登録で必ず入る値をここで足す
        return factory(User::class)->create(array_merge([
            'zip' => '150-0001',
            'address' => '東京都渋谷区神宮前1-1-1',
            'tel' => '090-0000-0001',
            'points' => 0,
        ], $attrs));
    }

    /** カートに入れる。price はカートの行に入る値（商品マスタの値と別に持っている） */
    private function putInCart(User $user, int $productId, int $price, int $quantity = 1): void
    {
        $cart = new Cart();
        $cart->user_id = $user->id;
        $cart->product_id = $productId;
        $cart->price = $price;
        $cart->quantity = $quantity;
        $cart->save();
    }

    private function complete(User $user, array $input = [])
    {
        return $this->actingAs($user)->post('/order/complete', array_merge([
            'payment_method' => 'card',
            'card_number' => '4242424242424242',
            'ship_name' => '日比 花子',
            'ship_zip' => '150-0001',
            'ship_address' => '東京都渋谷区神宮前1-1-1',
            'ship_tel' => '090-0000-0001',
        ], $input));
    }

    private function lastOrder()
    {
        return DB::table('orders')->orderBy('id', 'desc')->first();
    }
}

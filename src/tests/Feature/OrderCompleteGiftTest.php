<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MasterData;
use Tests\Support\OrderHelpers;
use Tests\TestCase;

/**
 * 仕様化テスト：注文確定で付くおまけ（キャンペーン）。
 *
 * - 春の青汁キャンペーン（2020/04〜）：青汁(1)か乳酸菌(3)が入っていればシェイカー(5)
 * - 夏の黒酢キャンペーン（2023/06〜）：黒酢(2)が入っていればレシピ本(HB-902)
 * - 重なったとき：黒酢＋乳酸菌で青汁なしなら、夏だけ（シェイカーは付かない）
 * おまけは 0円の注文明細として入り、在庫が1つ減る。
 */
class OrderCompleteGiftTest extends TestCase
{
    use RefreshDatabase, OrderHelpers;

    private const SHAKER = 5;
    private const RECIPE = 8;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00')); // 両方のキャンペーンの期間中
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** 商品 ID の並びでカートに入れて注文し、付いたおまけの商品 ID を返す */
    private function giftsFor(array $productIds): array
    {
        $prices = [1 => 3240, 2 => 2980, 3 => 3980, 4 => 980];
        $user = $this->makeUser();
        foreach ($productIds as $id) {
            $this->putInCart($user, $id, $prices[$id]);
        }

        $this->complete($user)->assertRedirect('/order/thanks');

        return DB::table('order_items')
            ->where('order_id', $this->lastOrder()->id)
            ->where('price', 0)
            ->orderBy('id')
            ->pluck('product_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
    }

    // ===== 組み合わせ =====

    public function test_青汁ならシェイカー()
    {
        $this->assertSame([self::SHAKER], $this->giftsFor([1]));
    }

    public function test_乳酸菌ならシェイカー()
    {
        $this->assertSame([self::SHAKER], $this->giftsFor([3]));
    }

    public function test_黒酢ならレシピ本だけ()
    {
        $this->assertSame([self::RECIPE], $this->giftsFor([2]));
    }

    public function test_黒酢と青汁なら両方()
    {
        // 夏の処理が先に動くので、レシピ本 → シェイカーの順に入る
        $this->assertSame([self::RECIPE, self::SHAKER], $this->giftsFor([2, 1]));
    }

    public function test_黒酢と乳酸菌ならレシピ本だけ()
    {
        $this->assertSame([self::RECIPE], $this->giftsFor([2, 3]));
    }

    public function test_黒酢と乳酸菌と青汁なら両方()
    {
        $this->assertSame([self::RECIPE, self::SHAKER], $this->giftsFor([2, 3, 1]));
    }

    public function test_お試しセットだけならおまけはない()
    {
        $this->assertSame([], $this->giftsFor([4]));
    }

    // ===== 明細と在庫 =====

    public function test_おまけは0円の明細で名前の頭に【おまけ】が付き在庫が1つ減る()
    {
        $this->giftsFor([1]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $this->lastOrder()->id,
            'product_id' => self::SHAKER,
            'product_name' => '【おまけ】ひびのシェイカー',
            'price' => 0,
            'quantity' => 1,
            'amount' => 0,
        ]);
        $this->assertSame(29, (int) DB::table('products')->where('id', self::SHAKER)->value('stock'));
    }

    public function test_シェイカーの在庫が0なら付かないが注文はできる()
    {
        DB::table('products')->where('id', self::SHAKER)->update(['stock' => 0]);

        $this->assertSame([], $this->giftsFor([1]));
    }

    public function test_おまけは商品の合計と送料に入らない()
    {
        $this->giftsFor([2, 1]);

        $order = $this->lastOrder();
        $this->assertSame(3240 + 2980, (int) $order->subtotal);
        $this->assertSame(0, (int) $order->shipping_fee);
    }

    // ===== 期間の境目（コードに書いてある開始日時の前後） =====

    public function test_春のキャンペーンは2020年4月1日0時0分0秒から()
    {
        Carbon::setTestNow(Carbon::parse('2020-03-31 23:59:59'));
        $this->assertSame([], $this->giftsFor([1]));

        Carbon::setTestNow(Carbon::parse('2020-04-01 00:00:00'));
        $this->assertSame([self::SHAKER], $this->giftsFor([1]));
    }

    public function test_夏のキャンペーンは2023年6月1日0時0分0秒から()
    {
        Carbon::setTestNow(Carbon::parse('2023-05-31 23:59:59'));
        $this->assertSame([], $this->giftsFor([2]));

        Carbon::setTestNow(Carbon::parse('2023-06-01 00:00:00'));
        $this->assertSame([self::RECIPE], $this->giftsFor([2]));
    }

    public function test_夏が始まる前は黒酢と乳酸菌でもシェイカーが付く()
    {
        // 重なりの決まり（夏だけにする）は、夏の期間中にしか効かない
        Carbon::setTestNow(Carbon::parse('2023-05-31 23:59:59'));
        $this->assertSame([self::SHAKER], $this->giftsFor([2, 3]));
    }
}

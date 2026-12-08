<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MasterData;
use Tests\Support\OrderHelpers;
use Tests\Support\SubscriptionHelpers;
use Tests\TestCase;

/**
 * 仕様化テスト：定期の受注バッチ（php artisan subscription:create-orders・毎日 3:00）。
 *
 * 画面を通さないので、HTTP の代わりに $this->artisan() でコマンドを動かす。
 * 「お届け日の5日前」に受注を作るので、時計を止めてから動かす。
 */
class SubscriptionBatchTest extends TestCase
{
    use RefreshDatabase, OrderHelpers, SubscriptionHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00')); // 5日後は 12/12
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function runBatch(): void
    {
        $this->artisan('subscription:create-orders')->assertExitCode(0);
    }

    private function ordersOf($subscription)
    {
        return DB::table('orders')->where('subscription_id', $subscription->id)->get();
    }

    // ===== どの定期が対象になるか =====

    public function test_お届け日が5日後の定期は受注される()
    {
        $s = $this->makeSubscription($this->makeUser(), ['next_delivery_date' => '2026-12-12']);

        $this->runBatch();

        $this->assertCount(1, $this->ordersOf($s));
    }

    public function test_お届け日が6日後の定期はまだ受注されない()
    {
        $s = $this->makeSubscription($this->makeUser(), ['next_delivery_date' => '2026-12-13']);

        $this->runBatch();

        $this->assertCount(0, $this->ordersOf($s));
    }

    public function test_お届け日が過ぎている定期も受注される()
    {
        $s = $this->makeSubscription($this->makeUser(), ['next_delivery_date' => '2026-11-01']);

        $this->runBatch();

        $this->assertCount(1, $this->ordersOf($s));
    }

    public function test_解約した定期は受注されない()
    {
        $s = $this->makeSubscription($this->makeUser(), ['canceled_at' => '2026-12-01 10:00:00']);

        $this->runBatch();

        $this->assertCount(0, $this->ordersOf($s));
    }

    // ===== 金額 =====

    public function test_定期は今の商品価格の10パーセント引きで端数は切り捨て送料は無料()
    {
        // 青汁 3240 × 0.9 = 2916
        $s = $this->makeSubscription($this->makeUser(), ['quantity' => 2]);

        $this->runBatch();

        $order = $this->ordersOf($s)->first();
        $this->assertSame(5832, (int) $order->subtotal);
        $this->assertSame(0, (int) $order->shipping_fee);
        $this->assertSame(5832, (int) $order->total);
        $this->assertSame(58, (int) $order->points_earned); // 5832 の 1% を切り捨て
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'ひびの青汁 30包（定期）',
            'price' => 2916,
            'quantity' => 2,
        ]);
    }

    public function test_代引きの定期は手数料330円が足される()
    {
        $s = $this->makeSubscription($this->makeUser(), ['payment_method' => 'cod', 'card_number' => null]);

        $this->runBatch();

        $order = $this->ordersOf($s)->first();
        $this->assertSame(330, (int) $order->cod_fee);
        $this->assertSame(2916 + 330, (int) $order->total);
    }

    public function test_お届け先は会員の住所でお届け日は次回お届け日()
    {
        $user = $this->makeUser(['address' => '大阪府大阪市北区梅田1-1-1']);
        $s = $this->makeSubscription($user);

        $this->runBatch();

        $order = $this->ordersOf($s)->first();
        $this->assertSame('大阪府大阪市北区梅田1-1-1', $order->ship_address);
        $this->assertSame('2026-12-12', $order->delivery_date);
    }

    // ===== 次回お届け日と回数 =====

    public function test_1か月ごとなら次回お届け日は1か月後で回数が1つ増える()
    {
        $s = $this->makeSubscription($this->makeUser(), ['cycle_id' => 3, 'next_delivery_date' => '2026-12-12']);

        $this->runBatch();

        $s->refresh();
        $this->assertSame('2027-01-12', $s->next_delivery_date);
        $this->assertSame(2, (int) $s->delivered_count);
    }

    public function test_30日ごとなら次回お届け日は30日後()
    {
        $s = $this->makeSubscription($this->makeUser(), ['cycle_id' => 1, 'next_delivery_date' => '2026-12-12']);

        $this->runBatch();

        $this->assertSame('2027-01-11', $s->refresh()->next_delivery_date);
    }

    public function test_1か月ごとで次回お届け日が1月31日なら次の次回お届け日は3月3日()
    {
        Carbon::setTestNow(Carbon::parse('2027-01-26 12:00:00'));
        $s = $this->makeSubscription($this->makeUser(), ['cycle_id' => 3, 'next_delivery_date' => '2027-01-31']);

        $this->runBatch();

        $this->assertSame('2027-03-03', $s->refresh()->next_delivery_date);
    }

    public function test_うるう年は1か月ごとで次回お届け日が1月31日なら次の次回お届け日は3月2日()
    {
        Carbon::setTestNow(Carbon::parse('2028-01-26 12:00:00'));
        $s = $this->makeSubscription($this->makeUser(), ['cycle_id' => 3, 'next_delivery_date' => '2028-01-31']);

        $this->runBatch();

        $this->assertSame('2028-03-02', $s->refresh()->next_delivery_date);
    }

    public function test_2か月ごとで次回お届け日が12月31日なら次の次回お届け日は3月3日()
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));
        $s = $this->makeSubscription($this->makeUser(), ['cycle_id' => 4, 'next_delivery_date' => '2026-12-31']);

        $this->runBatch();

        $this->assertSame('2027-03-03', $s->refresh()->next_delivery_date);
    }

    public function test_1回動かしても受注は1件だけ()
    {
        // お届け日が2か月前でも、1回のバッチで作る受注は1件（次回お届け日は1か月だけ進む）
        $s = $this->makeSubscription($this->makeUser(), ['next_delivery_date' => '2026-10-12']);

        $this->runBatch();

        $this->assertCount(1, $this->ordersOf($s));
        $this->assertSame('2026-11-12', $s->refresh()->next_delivery_date);
    }

    // ===== 3回目のプレゼント =====

    public function test_3回目のお届けには健康習慣ブックが付く()
    {
        $s = $this->makeSubscription($this->makeUser(), ['delivered_count' => 2]);

        $this->runBatch();

        $order = $this->ordersOf($s)->first();
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => 7,
            'product_name' => '【3回目プレゼント】ひびの健康習慣ブック（非売品）',
            'price' => 0,
        ]);
        $this->assertSame(499, (int) DB::table('products')->where('id', 7)->value('stock'));
    }

    public function test_2回目と4回目のお届けには健康習慣ブックは付かない()
    {
        $second = $this->makeSubscription($this->makeUser(), ['delivered_count' => 1]);
        $fourth = $this->makeSubscription($this->makeUser(), ['delivered_count' => 3]);

        $this->runBatch();

        foreach ([$second, $fourth] as $s) {
            $orderId = $this->ordersOf($s)->first()->id;
            $this->assertSame(1, DB::table('order_items')->where('order_id', $orderId)->count());
        }
    }

    // ===== 受注できないとき =====

    public function test_在庫が足りない定期は受注されず次回お届け日も変わらないがほかの定期は受注される()
    {
        DB::table('products')->where('id', 1)->update(['stock' => 1]);
        $short = $this->makeSubscription($this->makeUser(), ['product_id' => 1, 'quantity' => 2]);
        $other = $this->makeSubscription($this->makeUser(), ['product_id' => 2]);

        $this->runBatch();

        $this->assertCount(0, $this->ordersOf($short));
        $this->assertSame('2026-12-12', $short->refresh()->next_delivery_date);
        $this->assertCount(1, $this->ordersOf($other));
    }

    public function test_カードの決済に失敗した定期は受注されない()
    {
        $s = $this->makeSubscription($this->makeUser(), ['card_number' => '4000000000000002']);

        $this->runBatch();

        $this->assertCount(0, $this->ordersOf($s));
        $this->assertSame('2026-12-12', $s->refresh()->next_delivery_date);
    }
}

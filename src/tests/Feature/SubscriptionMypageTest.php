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
 * 仕様化テスト：定期の申し込み（POST /subscription）と、マイページのスキップ・解約。
 * どれも自分の定期を操作したときの動き。
 */
class SubscriptionMypageTest extends TestCase
{
    use RefreshDatabase, OrderHelpers, SubscriptionHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function apply($user, array $input = [])
    {
        return $this->actingAs($user)->post('/subscription', array_merge([
            'product_id' => 1,
            'cycle_id' => 3,
            'quantity' => 1,
            'payment_method' => 'card',
            'card_number' => '4242424242424242',
        ], $input));
    }

    private function lastSubscription()
    {
        return DB::table('subscriptions')->orderBy('id', 'desc')->first();
    }

    // ===== 申し込み =====

    public function test_申し込むと初回の受注ができ定期は1回目まで受注済みになる()
    {
        $user = $this->makeUser();

        $this->apply($user)->assertRedirect('/mypage/subscriptions');

        $s = $this->lastSubscription();
        $this->assertSame(1, (int) $s->delivered_count);
        $this->assertSame(1, DB::table('orders')->where('subscription_id', $s->id)->count());
    }

    public function test_初回は商品ごとのお試し価格で送料は無料()
    {
        $expected = [1 => 1980, 2 => 1980, 3 => 2480]; // 青汁・黒酢・乳酸菌
        foreach ($expected as $productId => $price) {
            $this->apply($this->makeUser(), ['product_id' => $productId]);

            $order = $this->lastOrder();
            $this->assertSame($price, (int) $order->subtotal, "商品 {$productId}");
            $this->assertSame(0, (int) $order->shipping_fee);
            $this->assertSame($price, (int) $order->total);
        }
    }

    public function test_数量が2なら初回価格の2倍()
    {
        $this->apply($this->makeUser(), ['quantity' => 2]);

        $this->assertSame(3960, (int) $this->lastOrder()->subtotal);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $this->lastOrder()->id,
            'product_name' => 'ひびの青汁 30包（定期・初回）',
            'price' => 1980,
            'quantity' => 2,
        ]);
    }

    public function test_申し込みの代引きは手数料330円が足される()
    {
        $this->apply($this->makeUser(), ['payment_method' => 'cod', 'card_number' => null]);

        $this->assertSame(1980 + 330, (int) $this->lastOrder()->total);
    }

    public function test_申し込みの付くポイントは初回価格の1パーセントで2倍デーは2倍()
    {
        $this->apply($this->makeUser());
        $this->assertSame(19, (int) $this->lastOrder()->points_earned); // 1980 の 1% = 19.8 → 19

        Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00'));
        $this->apply($this->makeUser());
        $this->assertSame(38, (int) $this->lastOrder()->points_earned);
    }

    public function test_1か月ごとで申し込むと次回お届け日は申し込んだ日の1か月後()
    {
        $this->apply($this->makeUser(), ['cycle_id' => 3]);

        $this->assertSame('2027-01-07', $this->lastSubscription()->next_delivery_date);
    }

    public function test_30日ごとで申し込むと次回お届け日は申し込んだ日の30日後()
    {
        $this->apply($this->makeUser(), ['cycle_id' => 1]);

        $this->assertSame('2027-01-06', $this->lastSubscription()->next_delivery_date);
    }

    public function test_1月31日に1か月ごとで申し込むと次回お届け日は3月3日()
    {
        Carbon::setTestNow(Carbon::parse('2027-01-31 12:00:00'));

        $this->apply($this->makeUser(), ['cycle_id' => 3]);

        $this->assertSame('2027-03-03', $this->lastSubscription()->next_delivery_date);
    }

    public function test_定期にできない商品は申し込めない()
    {
        $this->apply($this->makeUser(), ['product_id' => 4]) // お試しセット
            ->assertRedirect('/')
            ->assertSessionHas('error', 'この商品は定期コースにできません');

        $this->assertSame(0, DB::table('subscriptions')->count());
    }

    // ===== スキップ =====

    public function test_スキップすると次回お届け日が1周期先になり回数は変わらない()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['cycle_id' => 3, 'next_delivery_date' => '2027-01-12']);

        $this->actingAs($user)->post('/mypage/subscriptions/skip', ['subscription_id' => $s->id])
            ->assertSessionHas('message', '次回のお届けをスキップしました（次のお届け：2027-02-12）');

        $s->refresh();
        $this->assertSame('2027-02-12', $s->next_delivery_date);
        $this->assertSame(1, (int) $s->delivered_count);
    }

    public function test_30日ごとの定期をスキップすると30日先()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['cycle_id' => 1, 'next_delivery_date' => '2027-01-12']);

        $this->actingAs($user)->post('/mypage/subscriptions/skip', ['subscription_id' => $s->id]);

        $this->assertSame('2027-02-11', $s->refresh()->next_delivery_date);
    }

    public function test_次回お届け日が1月31日の1か月ごとの定期をスキップすると3月3日()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['cycle_id' => 3, 'next_delivery_date' => '2027-01-31']);

        $this->actingAs($user)->post('/mypage/subscriptions/skip', ['subscription_id' => $s->id]);

        $this->assertSame('2027-03-03', $s->refresh()->next_delivery_date);
    }

    public function test_解約した定期はスキップできない()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['canceled_at' => '2026-12-01 10:00:00']);

        $this->actingAs($user)->post('/mypage/subscriptions/skip', ['subscription_id' => $s->id])
            ->assertSessionHas('error', '定期コースが見つかりません');

        $this->assertSame('2026-12-12', $s->refresh()->next_delivery_date);
    }

    // ===== 解約（2023/02 青汁・乳酸菌は3回受け取るまで解約できない） =====

    public function test_青汁の定期は2回目までは解約できない()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['product_id' => 1, 'delivered_count' => 2]);

        $this->actingAs($user)->post('/mypage/subscriptions/cancel', ['subscription_id' => $s->id])
            ->assertSessionHas('error', 'この定期コースは3回目のお届けまで解約できません。お電話（0120-000-000）でご相談ください');

        $this->assertNull($s->refresh()->canceled_at);
    }

    public function test_乳酸菌の定期は2回目までは解約できない()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['product_id' => 3, 'delivered_count' => 2]);

        $this->actingAs($user)->post('/mypage/subscriptions/cancel', ['subscription_id' => $s->id]);

        $this->assertNull($s->refresh()->canceled_at);
    }

    public function test_青汁の定期は3回目の受注のあとなら解約できる()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['product_id' => 1, 'delivered_count' => 3]);

        $this->actingAs($user)->post('/mypage/subscriptions/cancel', ['subscription_id' => $s->id]);

        $this->assertSame('2026-12-07 12:00:00', $s->refresh()->canceled_at);
    }

    public function test_黒酢の定期は1回目のあとでも解約できる()
    {
        $user = $this->makeUser();
        $s = $this->makeSubscription($user, ['product_id' => 2, 'delivered_count' => 1]);

        $this->actingAs($user)->post('/mypage/subscriptions/cancel', ['subscription_id' => $s->id]);

        $this->assertNotNull($s->refresh()->canceled_at);
    }
}

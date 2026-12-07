<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MasterData;
use Tests\Support\OrderHelpers;
use Tests\TestCase;

/**
 * 仕様化テスト：注文確定で付くポイント。
 *
 * 2倍デー（毎月5・15・25日）は日付で変わるので、Carbon::setTestNow() で時計を止めて確かめる。
 */
class OrderCompletePointTest extends TestCase
{
    use RefreshDatabase, OrderHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); // 止めた時計を戻す（ほかのテストに持ち越さない）
        parent::tearDown();
    }

    /** その日時に、青汁1個（3240円）を注文して、付いたポイントを返す */
    private function earnedPointsOn(string $datetime, array $input = [], int $userPoints = 0): int
    {
        Carbon::setTestNow(Carbon::parse($datetime));
        $user = $this->makeUser(['points' => $userPoints]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, $input)->assertRedirect('/order/thanks');

        return (int) $this->lastOrder()->points_earned;
    }

    public function test_付くポイントは商品の合計の1パーセントで端数は切り捨て()
    {
        // 3240 × 0.01 = 32.4 → 32
        $this->assertSame(32, $this->earnedPointsOn('2026-12-07 12:00:00'));
    }

    public function test_付いたポイントは会員の保有ポイントに足され履歴に残る()
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00'));
        $user = $this->makeUser(['points' => 100]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user);

        $order = $this->lastOrder();
        $this->assertSame(132, (int) $user->fresh()->points);
        $this->assertDatabaseHas('point_histories', [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'points' => 32,
            'reason' => '注文で付与',
        ]);
    }

    public function test_ポイントを使っても付くポイントは商品の合計で決まる()
    {
        // 300pt 使っても、3240 の 1% のまま（使った分は引かない）
        $this->assertSame(32, $this->earnedPointsOn('2026-12-07 12:00:00', ['use_points' => 300], 1000));
    }

    public function test_送料と代引き手数料は付くポイントの計算に入らない()
    {
        $this->assertSame(32, $this->earnedPointsOn('2026-12-07 12:00:00', [
            'payment_method' => 'cod',
            'card_number' => null,
            'ship_address' => '沖縄県那覇市泉崎1-2-2',
        ]));
    }

    // ===== 2倍デー（毎月5・15・25日）。前後の日と比べる =====

    public function test_4日は2倍デーではない()
    {
        $this->assertSame(32, $this->earnedPointsOn('2026-12-04 12:00:00'));
    }

    public function test_5日は2倍デー()
    {
        $this->assertSame(64, $this->earnedPointsOn('2026-12-05 12:00:00'));
    }

    public function test_6日は2倍デーではない()
    {
        $this->assertSame(32, $this->earnedPointsOn('2026-12-06 12:00:00'));
    }

    public function test_15日は2倍デー()
    {
        $this->assertSame(64, $this->earnedPointsOn('2026-12-15 12:00:00'));
    }

    public function test_25日は2倍デー()
    {
        $this->assertSame(64, $this->earnedPointsOn('2026-12-25 12:00:00'));
    }

    public function test_2倍は切り捨てたあとのポイントを2倍にする()
    {
        // 32.4 → 32 → 64（64.8 を切り捨てて 64 ではなく、先に切り捨ててから2倍）
        // 違いが出る金額で確かめる：3290 × 0.01 = 32.9 → 32 → 64（先に2倍なら 65.8 → 65）
        Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00'));
        $user = $this->makeUser();
        $this->putInCart($user, 4, 3290);

        $this->complete($user);

        $this->assertSame(64, (int) $this->lastOrder()->points_earned);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MasterData;
use Tests\Support\OrderHelpers;
use Tests\Support\SubscriptionHelpers;
use Tests\TestCase;

/**
 * あるべき形のテスト：他人の注文・定期は、見えない・変えられない。
 *
 * 仕様化テスト（今の動きを写す）とは違い、期待値は「あるべき動き」。
 * 赤になったら、テストを今の動きに合わせて書き換えるのではなく、穴が見つかったとして直す。
 * ID は URL だけでなく、フォームで送る値（subscription_id）も書き換えられる前提で確かめる。
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase, OrderHelpers, SubscriptionHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
    }

    /** 他人（被害者）の注文を、ふつうに注文して作る */
    private function othersOrder()
    {
        $victim = $this->makeUser();
        $this->putInCart($victim, 1, 3240);
        $this->complete($victim, [
            'ship_name' => '被害 太郎',
            'ship_address' => '京都府京都市下京区烏丸通七条下ル東塩小路町721-1',
            'ship_tel' => '075-000-9999',
        ]);

        return $this->lastOrder();
    }

    // ===== 注文の詳細（URL の数字） =====

    public function test_自分の注文の詳細は見える()
    {
        $me = $this->makeUser();
        $this->putInCart($me, 1, 3240);
        $this->complete($me, ['ship_tel' => '090-1111-2222']);

        $this->actingAs($me)->get('/mypage/orders/' . $this->lastOrder()->id)
            ->assertOk()
            ->assertSee('090-1111-2222');
    }

    public function test_他人の注文の詳細は見えない()
    {
        $order = $this->othersOrder();
        $attacker = $this->makeUser();

        $response = $this->actingAs($attacker)->get('/mypage/orders/' . $order->id);

        // 403 ではなく 404：「その番号の注文がある」ことも教えない（ログインの「ID かパスワードが違います」と同じ考え）
        $response->assertNotFound();
        $response->assertDontSee('075-000-9999');
        $response->assertDontSee('烏丸通七条下ル');
    }

    public function test_ログインしていなければ注文の詳細はログイン画面へ()
    {
        $order = $this->othersOrder();
        auth()->logout();

        $this->get('/mypage/orders/' . $order->id)->assertRedirect('/login');
    }

    // ===== 定期の操作（フォームで送る subscription_id） =====

    public function test_他人の定期はスキップできない()
    {
        $victim = $this->makeUser();
        $s = $this->makeSubscription($victim, ['next_delivery_date' => '2027-01-12']);
        $attacker = $this->makeUser();

        $this->actingAs($attacker)->post('/mypage/subscriptions/skip', ['subscription_id' => $s->id]);

        $this->assertSame('2027-01-12', $s->refresh()->next_delivery_date, '他人の定期の次回お届け日が変わってしまう');
    }

    public function test_他人の定期は解約できない()
    {
        $victim = $this->makeUser();
        $s = $this->makeSubscription($victim, ['product_id' => 2]); // 回数の縛りがない黒酢
        $attacker = $this->makeUser();

        $this->actingAs($attacker)->post('/mypage/subscriptions/cancel', ['subscription_id' => $s->id]);

        $this->assertNull($s->refresh()->canceled_at, '他人の定期が解約されてしまう');
    }

    public function test_他人の定期のお届け日と周期は変えられない()
    {
        $victim = $this->makeUser();
        $s = $this->makeSubscription($victim, ['next_delivery_date' => '2027-01-12', 'cycle_id' => 3]);
        $attacker = $this->makeUser();

        $this->actingAs($attacker)->post('/mypage/subscriptions/change', [
            'subscription_id' => $s->id,
            'next_delivery_date' => '2027-02-20',
            'cycle_id' => 1,
        ]);

        $s->refresh();
        $this->assertSame('2027-01-12', $s->next_delivery_date, '他人の定期のお届け日が変わってしまう');
        $this->assertSame(3, (int) $s->cycle_id);
    }

    public function test_自分の定期のお届け日と周期は変えられる()
    {
        // 上のテストが「そもそも変更が効いていないから緑」にならないよう、自分のものは変わることも確かめる
        $me = $this->makeUser();
        $s = $this->makeSubscription($me, ['next_delivery_date' => '2027-01-12', 'cycle_id' => 3]);

        $this->actingAs($me)->post('/mypage/subscriptions/change', [
            'subscription_id' => $s->id,
            'next_delivery_date' => '2027-02-20',
            'cycle_id' => 1,
        ]);

        $this->assertSame('2027-02-20', $s->refresh()->next_delivery_date);
    }
}

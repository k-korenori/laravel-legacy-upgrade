<?php

namespace Tests\Feature;

use App\Cart;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MasterData;
use Tests\TestCase;

/**
 * 仕様化テスト：注文確定（POST /order/complete）の金額。
 *
 * 「正しいか」ではなく「今こう動いている」を固める。値が変だと思っても、ここでは直さない。
 * ポイントの付与は日付（2倍デー）で変わるので、このファイルでは確かめない（日付を止める準備のあとで足す）。
 */
class OrderCompleteAmountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        MasterData::seedProducts();
        Mail::fake();
    }

    private function makeUser(array $attrs = []): User
    {
        return factory(User::class)->create(array_merge([
            'address' => '東京都渋谷区神宮前1-1-1',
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

    // ===== 送料 =====

    public function test_商品の合計が5000円未満なら送料は500円()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 1, 3240); // 青汁

        $this->complete($user)->assertRedirect('/order/thanks');

        $order = $this->lastOrder();
        $this->assertSame(3240, (int) $order->subtotal);
        $this->assertSame(500, (int) $order->shipping_fee);
        $this->assertSame(3740, (int) $order->total);
    }

    public function test_商品の合計が4999円なら送料は500円()
    {
        $user = $this->makeUser();
        // 境目を作るため、カートの行の値を直接決める（お試しセットはキャンペーンの対象外）
        $this->putInCart($user, 4, 4999);

        $this->complete($user);

        $this->assertSame(500, (int) $this->lastOrder()->shipping_fee);
    }

    public function test_商品の合計がちょうど5000円なら送料は無料()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 4, 2500, 2);

        $this->complete($user);

        $order = $this->lastOrder();
        $this->assertSame(5000, (int) $order->subtotal);
        $this->assertSame(0, (int) $order->shipping_fee);
        $this->assertSame(5000, (int) $order->total);
    }

    public function test_お届け先が北海道なら送料は1000円()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['ship_address' => '北海道札幌市中央区北1条西2-1']);

        $this->assertSame(1000, (int) $this->lastOrder()->shipping_fee);
    }

    public function test_お届け先が沖縄県なら送料は1200円()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['ship_address' => '沖縄県那覇市泉崎1-2-2']);

        $this->assertSame(1200, (int) $this->lastOrder()->shipping_fee);
    }

    public function test_北海道は商品の合計が5000円以上でも送料1000円()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 4, 2500, 2);

        $this->complete($user, ['ship_address' => '北海道札幌市中央区北1条西2-1']);

        $order = $this->lastOrder();
        $this->assertSame(1000, (int) $order->shipping_fee);
        $this->assertSame(6000, (int) $order->total);
    }

    public function test_送料は会員の住所ではなくお届け先の住所で決まる()
    {
        $user = $this->makeUser(['address' => '北海道札幌市中央区北1条西2-1']);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['ship_address' => '東京都渋谷区神宮前1-1-1']);

        $this->assertSame(500, (int) $this->lastOrder()->shipping_fee);
    }

    // ===== 代引き手数料 =====

    public function test_代引きなら手数料330円が合計に足される()
    {
        $user = $this->makeUser();
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['payment_method' => 'cod', 'card_number' => null]);

        $order = $this->lastOrder();
        $this->assertSame(330, (int) $order->cod_fee);
        $this->assertSame(3240 + 500 + 330, (int) $order->total);
    }

    // ===== ポイントの利用 =====

    public function test_ポイントを使うと合計から引かれ履歴にマイナスで残る()
    {
        $user = $this->makeUser(['points' => 1000]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['use_points' => 300]);

        $order = $this->lastOrder();
        $this->assertSame(300, (int) $order->points_used);
        $this->assertSame(3240 + 500 - 300, (int) $order->total);
        $this->assertDatabaseHas('point_histories', [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'points' => -300,
            'reason' => '注文で利用',
        ]);
    }

    public function test_保有より多いポイントは使えず注文はできない()
    {
        $user = $this->makeUser(['points' => 100]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['use_points' => 101])
            ->assertSessionHas('error', 'ご利用ポイントが保有ポイントを超えています');

        $this->assertSame(0, DB::table('orders')->count());
    }

    public function test_送料込みの合計まではポイントで払える()
    {
        $user = $this->makeUser(['points' => 5000]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['use_points' => 3740]);

        $this->assertSame(0, (int) $this->lastOrder()->total);
    }

    public function test_合計より多いポイントは使えず注文はできない()
    {
        $user = $this->makeUser(['points' => 5000]);
        $this->putInCart($user, 1, 3240);

        $this->complete($user, ['use_points' => 3741])
            ->assertSessionHas('error', 'ご利用ポイントがお支払いの合計を超えています');

        $this->assertSame(0, DB::table('orders')->count());
    }
}

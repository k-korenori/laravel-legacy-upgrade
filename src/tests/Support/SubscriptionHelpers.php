<?php

namespace Tests\Support;

use App\Subscription;
use App\User;

/**
 * 定期のテストで共通に使う手順。
 * 周期のマスタ（subscription_cycles）はマイグレーションが ID 付きで入れる：
 * 1=30日ごと・2=60日ごと・3=1か月ごと・4=2か月ごと
 */
trait SubscriptionHelpers
{
    private function makeSubscription(User $user, array $attrs = []): Subscription
    {
        $subscription = new Subscription();
        foreach (array_merge([
            'user_id' => $user->id,
            'product_id' => 1, // 青汁
            'cycle_id' => 3,   // 1か月ごと
            'quantity' => 1,
            'payment_method' => 'card',
            'card_number' => '4242424242424242',
            'next_delivery_date' => '2026-12-12',
            'delivered_count' => 1,
            'canceled_at' => null,
        ], $attrs) as $key => $value) {
            $subscription->$key = $value;
        }
        $subscription->save();

        return $subscription;
    }
}

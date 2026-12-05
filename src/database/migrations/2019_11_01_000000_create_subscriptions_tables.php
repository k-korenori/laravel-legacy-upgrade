<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSubscriptionsTables extends Migration
{
    public function up()
    {
        // 定期の周期
        Schema::create('subscription_cycles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->integer('days')->nullable();   // ◯日ごと
            $table->integer('months')->nullable(); // ◯か月ごと
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        $now = date('Y-m-d H:i:s');
        DB::table('subscription_cycles')->insert([
            ['id' => 1, 'name' => '30日ごと', 'days' => 30, 'months' => null, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => '60日ごと', 'days' => 60, 'months' => null, 'sort' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => '1か月ごと', 'days' => null, 'months' => 1, 'sort' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => '2か月ごと', 'days' => null, 'months' => 2, 'sort' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 定期設定
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('cycle_id');
            $table->integer('quantity');
            $table->string('payment_method', 20); // card / cod
            $table->string('card_number', 20)->nullable(); // 継続課金用
            $table->date('next_delivery_date');
            $table->integer('delivered_count')->default(0); // 何回目まで受注したか
            $table->dateTime('canceled_at')->nullable();
            $table->timestamps();
        });

        // ポイントの履歴
        Schema::create('point_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->integer('points'); // 付与はプラス、利用・失効はマイナス
            $table->string('reason', 50);
            $table->timestamps();
        });

        // 受注に定期・ポイントの列を足す
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('subscription_id')->nullable()->after('user_id');
            $table->date('delivery_date')->nullable()->after('ship_tel');
            $table->integer('points_used')->default(0)->after('cod_fee');
            $table->integer('points_earned')->default(0)->after('points_used');
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subscription_id', 'delivery_date', 'points_used', 'points_earned']);
        });
        Schema::dropIfExists('point_histories');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_cycles');
    }
}

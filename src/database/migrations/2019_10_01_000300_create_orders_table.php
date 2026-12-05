<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        // 受注
        Schema::create('orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('order_no', 30);
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('new'); // new / shipped / canceled
            $table->string('payment_method', 20);         // card / cod
            $table->integer('subtotal');
            $table->integer('shipping_fee');
            $table->integer('cod_fee')->default(0);
            $table->integer('total');
            $table->string('ship_name');
            $table->string('ship_zip', 8);
            $table->string('ship_address');
            $table->string('ship_tel', 20);
            $table->text('note')->nullable();
            $table->dateTime('ordered_at');
            $table->timestamps();
        });

        // 受注サブ（明細）
        Schema::create('order_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_name');
            $table->integer('price');
            $table->integer('quantity');
            $table->integer('amount');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
}

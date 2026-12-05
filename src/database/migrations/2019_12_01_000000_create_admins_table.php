<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CreateAdminsTable extends Migration
{
    public function up()
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('login_id', 50)->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // 初期の管理者
        DB::table('admins')->insert([
            'name' => '管理者',
            'login_id' => 'admin',
            'password' => Hash::make('admin1234'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('admins');
    }
}

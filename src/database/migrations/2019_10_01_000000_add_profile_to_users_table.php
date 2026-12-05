<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProfileToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kana')->nullable()->after('name');
            $table->string('zip', 8)->nullable();
            $table->string('address')->nullable();
            $table->string('tel', 20)->nullable();
            $table->integer('points')->default(0);
            $table->tinyInteger('is_admin')->default(0);
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kana', 'zip', 'address', 'tel', 'points', 'is_admin']);
        });
    }
}

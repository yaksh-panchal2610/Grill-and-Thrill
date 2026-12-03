<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insert([
            ['key' => 'shop_open', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'open_time', 'value' => '12:00', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'close_time', 'value' => '23:00', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'closed_message', 'value' => 'We are closed right now. Please come back during opening hours.', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'admin_email', 'value' => '', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('settings');
    }
}
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCheckoutFieldsToOrdersTables extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount', 6, 2)->default(0);
            $table->string('promo_code', 40)->nullable();
            $table->string('post_code', 12)->nullable();
            $table->integer('group_order_id')->nullable();
            $table->timestamp('paid_at')->nullable();
        });

        Schema::table('order_details', function (Blueprint $table) {
            $table->string('member_name', 60)->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount', 'promo_code', 'post_code', 'group_order_id', 'paid_at']);
        });

        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn('member_name');
        });
    }
}
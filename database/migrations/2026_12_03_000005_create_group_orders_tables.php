<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGroupOrdersTables extends Migration
{
    public function up()
    {
        Schema::create('group_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->integer('customer_id');
            $table->string('title')->nullable();
            $table->string('status')->default('open'); // open, locked, ordered
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('group_order_items', function (Blueprint $table) {
            $table->id();
            $table->integer('group_order_id');
            $table->string('member_name', 60);
            $table->string('member_token', 40);
            $table->integer('product_id');
            $table->string('variation')->nullable();
            $table->string('flavour')->nullable();
            $table->string('side')->nullable();
            $table->string('sauce')->nullable();
            $table->string('drink')->nullable();
            $table->string('removable')->nullable();
            $table->decimal('price', 6, 2);
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('group_order_items');
        Schema::dropIfExists('group_orders');
    }
}
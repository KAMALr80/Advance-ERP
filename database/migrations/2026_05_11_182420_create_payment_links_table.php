<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentLinksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('payment_links')) {
            Schema::create('payment_links', function (Blueprint $table) {
                $table->increments('id');
                $table->string('token', 100)->unique();
                $table->integer('customer_id')->index();
                $table->decimal('total_amount', 22, 4)->default(0.0000);
                $table->string('status')->default('Pending'); // Pending, Paid, Failed, Expired, Partial Paid
                $table->datetime('expires_at');
                $table->integer('created_by')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payment_link_items')) {
            Schema::create('payment_link_items', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('payment_link_id')->index();
                $table->integer('transaction_id')->index();
                $table->decimal('amount', 22, 4)->default(0.0000);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payment_link_items');
        Schema::dropIfExists('payment_links');
    }
}

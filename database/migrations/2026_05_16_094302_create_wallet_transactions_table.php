<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWalletTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('business_id')->unsigned()->index();
            $table->integer('contact_id')->unsigned()->index();
            $table->enum('type', ['credit', 'debit']);
            $table->decimal('amount', 22, 4)->default(0);
            $table->string('description')->nullable();
            $table->integer('transaction_id')->unsigned()->nullable()->index();
            $table->integer('created_by')->unsigned()->nullable();
            $table->timestamps();

            // Foreign keys if necessary
            // $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            // $table->foreign('contact_id')->references('id')->on('contacts')->onDelete('cascade');
            // $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wallet_transactions');
    }
}

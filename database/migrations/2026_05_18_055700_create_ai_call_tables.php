<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAiCallTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ai_call_campaigns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('status')->default('active'); // active, paused, completed
            $table->integer('created_by')->unsigned();
            $table->timestamps();
        });

        Schema::create('ai_call_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('customer_id')->unsigned()->nullable();
            $table->integer('transaction_id')->unsigned()->nullable();
            $table->bigInteger('campaign_id')->unsigned()->nullable();
            $table->string('call_id')->nullable(); // Vapi call ID
            $table->string('status')->nullable(); // ringing, answered, completed, failed
            $table->string('outcome')->nullable(); // payment promised, callback later, etc.
            $table->integer('duration')->nullable();
            $table->string('recording_url')->nullable();
            $table->text('transcript')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_call_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('call_log_id')->unsigned();
            $table->string('role'); // AI, customer
            $table->text('message');
            $table->timestamps();
        });

        Schema::create('ai_call_queue', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('campaign_id')->unsigned()->nullable();
            $table->integer('customer_id')->unsigned();
            $table->integer('transaction_id')->unsigned()->nullable();
            $table->string('status')->default('pending'); // pending, calling, completed, failed
            $table->integer('retry_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ai_call_queue');
        Schema::dropIfExists('ai_call_messages');
        Schema::dropIfExists('ai_call_logs');
        Schema::dropIfExists('ai_call_campaigns');
    }
}

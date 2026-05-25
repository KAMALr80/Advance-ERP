<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLoyaltyFieldsToContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->decimal('wallet_balance', 22, 4)->default(0)->after('balance');
            $table->string('referral_code')->nullable()->unique()->after('wallet_balance');
            $table->integer('referred_by')->nullable()->index()->after('referral_code');
            $table->string('membership_tier')->nullable()->after('referred_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['wallet_balance', 'referral_code', 'referred_by', 'membership_tier']);
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOfflineFieldsToTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'offline_id')) {
                $table->string('offline_id', 64)->nullable()->index()->after('id');
            }
            if (!Schema::hasColumn('transactions', 'sync_status')) {
                $table->tinyInteger('sync_status')->default(0)->index()->comment('0=synced, 1=pending_sync')->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'offline_id')) {
                $table->dropColumn('offline_id');
            }
            if (Schema::hasColumn('transactions', 'sync_status')) {
                $table->dropColumn('sync_status');
            }
        });
    }
}

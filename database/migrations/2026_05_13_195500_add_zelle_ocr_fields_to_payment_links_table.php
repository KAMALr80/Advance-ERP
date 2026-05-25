<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddZelleOcrFieldsToPaymentLinksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payment_links', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_links', 'zelle_ocr_text')) {
                $table->text('zelle_ocr_text')->nullable()->after('zelle_memo');
                $table->string('zelle_ocr_status')->nullable()->after('zelle_ocr_text');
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
        Schema::table('payment_links', function (Blueprint $table) {
            $table->dropColumn(['zelle_ocr_text', 'zelle_ocr_status']);
        });
    }
}

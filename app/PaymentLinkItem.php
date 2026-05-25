<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaymentLinkItem extends Model
{
    protected $table = 'payment_link_items';

    protected $fillable = [
        'payment_link_id',
        'transaction_id',
        'amount'
    ];

    /**
     * Get the payment link this item belongs to.
     */
    public function paymentLink()
    {
        return $this->belongsTo(\App\PaymentLink::class, 'payment_link_id');
    }

    /**
     * Get the ERP transaction (sell invoice) associated with this item.
     */
    public function transaction()
    {
        return $this->belongsTo(\App\Transaction::class, 'transaction_id');
    }
}

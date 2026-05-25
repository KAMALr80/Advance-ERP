<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    protected $table = 'payment_links';

    protected $fillable = [
        'token',
        'customer_id',
        'total_amount',
        'status',
        'expires_at',
        'created_by',
        'note',
        'zelle_receipt',
        'zelle_memo',
        'zelle_ocr_text',
        'zelle_ocr_status'
    ];

    protected $dates = [
        'expires_at'
    ];

    /**
     * Get the customer (Contact) associated with the payment link.
     */
    public function customer()
    {
        return $this->belongsTo(\App\Contact::class, 'customer_id');
    }

    /**
     * Get the items (Invoices) under this payment link.
     */
    public function items()
    {
        return $this->hasMany(\App\PaymentLinkItem::class, 'payment_link_id');
    }

    /**
     * Get the user who created the payment link.
     */
    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}

<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AICallQueue extends Model
{
    protected $guarded = ['id'];
    protected $table = 'ai_call_queue';

    public function campaign()
    {
        return $this->belongsTo(AICallCampaign::class, 'campaign_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'customer_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}

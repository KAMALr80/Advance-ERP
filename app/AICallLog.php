<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AICallLog extends Model
{
    protected $guarded = ['id'];
    protected $table = 'ai_call_logs';

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'customer_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function campaign()
    {
        return $this->belongsTo(AICallCampaign::class, 'campaign_id');
    }

    public function messages()
    {
        return $this->hasMany(AICallMessage::class, 'call_log_id');
    }
}

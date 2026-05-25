<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AICallCampaign extends Model
{
    protected $guarded = ['id'];
    protected $table = 'ai_call_campaigns';

    public function logs()
    {
        return $this->hasMany(AICallLog::class, 'campaign_id');
    }

    public function queue()
    {
        return $this->hasMany(AICallQueue::class, 'campaign_id');
    }
}

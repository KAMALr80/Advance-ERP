<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AICallMessage extends Model
{
    protected $guarded = ['id'];
    protected $table = 'ai_call_messages';

    public function log()
    {
        return $this->belongsTo(AICallLog::class, 'call_log_id');
    }
}

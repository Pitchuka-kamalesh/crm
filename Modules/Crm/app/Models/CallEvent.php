<?php

namespace Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

class CallEvent extends Model
{
    /**
     * The attributes that are mass assignable.
     */
        public $timestamps = false;   // the table has only created_at, set by the database default
    protected $table = 'crm.call_events';
    protected $fillable = ['call_log_id', 'event', 'payload'];
    protected $casts = ['payload' => 'array'];
}

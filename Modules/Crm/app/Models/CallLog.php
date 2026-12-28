<?php

namespace Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

class CallLog extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
    'client_ref', 'user_id', 'lead_id', 'lead_ref', 'agent_number', 'destination',
    'vendor_call_id', 'status', 'answered_at', 'ended_at', 'duration',
    'hangup_cause', 'recording_url', 'recording_path', 'recording_mime',
    'recording_bytes', 'error',
];

protected $casts = [
    'answered_at'     => 'datetime',
    'ended_at'        => 'datetime',
    'duration'        => 'integer',
    'recording_bytes' => 'integer',
];
    protected $table = 'crm.call_logs';
    public const RANK =  ['initiated'=>0,'ringing'=>1,'answered'=>2,'completed'=>3,'no_answer'=>3,'busy'=>3,'failed'=>3];

    // Webhooks can arrive out of order, so a status may only move forward in this list
    public function canMoveTo(string $s): bool
    {
        return (self::RANK[$s] ?? -1) > (self::RANK[$this->status] ?? -1);
    } 
}

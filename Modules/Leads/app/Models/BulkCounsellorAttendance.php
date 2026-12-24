<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Model;

class BulkCounsellorAttendance extends Model
{
    protected $table = 'crm.bulk_counsellor_attendance';
    public $timestamps = false;

    protected $fillable = [
        'attendance_date',
        'emp_code',
        'emp_name',
        'is_present',
        'leads_allocated_count',
        'marked_by',
        'marked_ip',
        'marked_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'is_present' => 'boolean',
            'leads_allocated_count' => 'integer',
            'marked_at' => 'datetime',
        ];
    }
}

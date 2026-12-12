<?php

namespace Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

class EmpExamSlot extends Model
{
    protected $table = 'crm.emp_exam_slots';
    protected $primaryKey = 'sno';
    public $timestamps = false;

    protected $fillable = [
        'date',
        'slot',
        'ph1',
        'ph2',
        'ph3',
        'ph4',
        'ph5',
        'd1',
        'd2',
        'examcode',
        'resumecode',
        'loguserid',
        'logdatetime',
        'ipaddress',
    ];
}

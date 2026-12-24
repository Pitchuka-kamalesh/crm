<?php

namespace Modules\Crm\Models;

use Illuminate\Database\Eloquent\Model;

class NoExamDay extends Model
{
    protected $table = 'crm.no_exam_days';
    public $timestamps = false;

    protected $fillable = [
        'exam_date',
        'locked_by',
        'locked_ip',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'locked_at' => 'datetime',
        ];
    }
}

<?php

namespace Modules\Leads\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class BulkLead extends Model
{
    protected $table = 'crm.bulkleads';
    protected $primaryKey = 'phoneno';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'applino',
        'phoneno',
        'phnostatus',
        'enquirydate',
        'empcode',
        'allocated_at',
        'log_userid',
        'log_ipaddress',
        'log_timestamp',
    ];

    protected function casts(): array
    {
        return [
            'enquirydate' => 'date',
            'allocated_at' => 'datetime',
            'log_timestamp' => 'datetime',
        ];
    }

    public static function ensureTableExists(): void
    {
        try {
            DB::statement('CREATE SCHEMA IF NOT EXISTS crm');
            DB::statement('CREATE TABLE IF NOT EXISTS crm.bulkleads (LIKE crm.leads INCLUDING ALL)');
        } catch (\Throwable $e) {
            // Ignore if DB user lacks DDL privileges; table should be created via SQL script
        }
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(\Modules\Crm\Models\CrmStudentRegistration::class, 'applino', 'applinano');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Employee::class, 'empcode', 'emp_code');
    }

    public function telecallerLead(): HasOne
    {
        return $this->hasOne(\Modules\Leads\Models\TelecallerLead::class, 'applino', 'applino');
    }

    public function scopeAllocated(Builder $query): Builder
    {
        return $query->whereNotNull('empcode')
            ->where('empcode', '!=', '')
            ->where('empcode', '!=', '0');
    }

    public function scopeUnallocated(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('empcode')
                ->orWhere('empcode', '')
                ->orWhere('empcode', '0');
        });
    }
}

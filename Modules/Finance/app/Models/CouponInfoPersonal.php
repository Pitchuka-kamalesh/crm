<?php

namespace Modules\Finance\Models;

use App\Models\CrmStudentRegistration;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponInfoPersonal extends Model
{
    use HasFactory;

    protected $table = 'finance.couponinfo_personal';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'id'             => 'integer',
        'coupcount'      => 'integer',
        'coucharcount'   => 'integer',
        'coupcurrcount'  => 'integer',
        'discountamount' => 'float',
        'discount'       => 'float',
        'log_timestamp'  => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(CrmStudentRegistration::class, 'applino', 'applinano');
    }

    public function scopeActive($query)
    {
        return $query->where('coupstatus', 'ACTIVE')->orWhere('coupstatus', 1);
    }

    public function scopeByCandidate($query, $applino)
    {
        return $query->where('applino', $applino);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchasePlan extends Model
{
    use HasFactory;

    protected $table = 'purchase_plans';
    protected $guarded = ['id'];

    protected $casts = [
        'plan_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(PurchasePlanItem::class, 'purchase_plan_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

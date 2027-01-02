<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const PAYMENT_TYPE_CASH = 'cash';
    public const PAYMENT_TYPE_CREDIT = 'credit';

    protected $table = 'orders';
    protected $guarded = ['id'];

    public function User()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function Orders()
    {
        return $this->hasMany(OrderDetail::class, 'order_id', 'id');
    }

    public function Returns()
    {
        return $this->hasMany(OrderReturn::class, 'order_id');
    }

    public function ReturnDetails()
    {
        return $this->hasManyThrough(OrderReturnDetail::class, OrderReturn::class, 'order_id', 'order_return_id');
    }

    public function Customer()
    {
        return $this->belongsTo(MasterCustomer::class, 'customer_id')->withTrashed();
    }

    public function paymentTerm()
    {
        return $this->belongsTo(MasterPaymentTerm::class, 'payment_term_id')->withTrashed();
    }
}

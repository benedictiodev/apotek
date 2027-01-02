<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderReturn extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_CASH = 'cash';
    public const TYPE_EXCHANGE = 'exchange';

    protected $table = 'order_returns';
    protected $guarded = ['id'];

    public function Order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withTrashed();
    }

    public function User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function Details(): HasMany
    {
        return $this->hasMany(OrderReturnDetail::class, 'order_return_id');
    }

    public function ExchangeDetails(): HasMany
    {
        return $this->hasMany(OrderReturnExchangeDetail::class, 'order_return_id');
    }
}

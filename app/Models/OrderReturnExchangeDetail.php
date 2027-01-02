<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturnExchangeDetail extends Model
{
    use HasFactory;

    protected $table = 'order_return_exchange_details';
    protected $guarded = ['id'];

    public function OrderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    public function Product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function Stock(): BelongsTo
    {
        return $this->belongsTo(ProductStock::class, 'product_stok_id');
    }
}

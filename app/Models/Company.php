<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_RETAIL = 'RETAIL';
    public const TYPE_SUPPLIER = 'SUPPLIER';

    protected $table = 'companies';
    protected $guarded = ['id'];

    public function isSupplier(): bool
    {
        return $this->type === self::TYPE_SUPPLIER;
    }
}

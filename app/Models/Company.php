<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_RETAIL = 'RETAIL';

    public const TYPE_SUPPLIER = 'SUPPLIER';

    protected $table = 'companies';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::created(function (Company $company) {
            $company->setting()->create([
                'is_auto_print' => true,
            ]);

            MasterPaymentTerm::seedDefaultsForCompany($company->id);
        });
    }

    public function setting(): HasOne
    {
        return $this->hasOne(Setting::class, 'company_id');
    }

    public function isSupplier(): bool
    {
        return $this->type === self::TYPE_SUPPLIER;
    }

    public function isAutoPrintEnabled(): bool
    {
        return (bool) ($this->setting?->is_auto_print ?? true);
    }
}

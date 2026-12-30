<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPaymentTerm extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const UNIT_DAY = 'day';
    public const UNIT_WEEK = 'week';
    public const UNIT_MONTH = 'month';

    protected $table = 'master_payment_terms';
    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'integer',
    ];

    public function Company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public static function units(): array
    {
        return [
            self::UNIT_DAY => 'Hari',
            self::UNIT_WEEK => 'Minggu',
            self::UNIT_MONTH => 'Bulan',
        ];
    }

    public function unitLabel(): string
    {
        return self::units()[$this->unit] ?? ucfirst($this->unit);
    }

    /**
     * Hitung tanggal jatuh tempo dari tanggal acuan (tanggal order) + durasi tempo.
     */
    public function calculateDueDate($baseDate): Carbon
    {
        $date = Carbon::parse($baseDate)->startOfDay();

        return match ($this->unit) {
            self::UNIT_WEEK => $date->addWeeks($this->value),
            self::UNIT_MONTH => $date->addMonthsNoOverflow($this->value),
            default => $date->addDays($this->value),
        };
    }

    public static function defaultTerms(): array
    {
        return [
            ['name' => '1 Minggu', 'value' => 1, 'unit' => self::UNIT_WEEK],
            ['name' => '2 Minggu', 'value' => 2, 'unit' => self::UNIT_WEEK],
            ['name' => '1 Bulan', 'value' => 1, 'unit' => self::UNIT_MONTH],
        ];
    }

    /**
     * Isi pilihan tempo bawaan untuk company tertentu tanpa menduplikasi data.
     */
    public static function seedDefaultsForCompany(int $companyId): void
    {
        foreach (self::defaultTerms() as $term) {
            self::firstOrCreate(
                [
                    'company_id' => $companyId,
                    'name' => $term['name'],
                ],
                [
                    'value' => $term['value'],
                    'unit' => $term['unit'],
                ]
            );
        }
    }
}

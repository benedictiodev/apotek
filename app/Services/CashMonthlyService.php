<?php

namespace App\Services;

use App\Models\CashMonthly;
use App\Models\User;
use Carbon\Carbon;

class CashMonthlyService
{
    public function getCashMonthlyToday(User $user)
    {
        return CashMonthly::query()
            ->where("company_id", $user->company_id)
            ->where("date", Carbon::now()->toDateString())->first();
    }

    public function store(array $data)
    {
        return CashMonthly::query()->create($data);
    }

    public function update(int $id, array $data)
    {
        $cashMonthly = CashMonthly::query()->findOrFail($id);

        return $cashMonthly->update($data);
    }
}

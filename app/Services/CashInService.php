<?php

namespace App\Services;

use App\Models\CashIn;

class CashInService
{
    public function store(array $data)
    {
        return CashIn::query()->create($data);
    }
}

<?php

namespace App\Services;

use App\Models\StockLog;

class StockLogService
{
    public function store(array $data)
    {
        return StockLog::query()->create($data);
    }
}

<?php

namespace App\Services;

use App\Models\OrderDetail;
use App\Models\User;
use Carbon\Carbon;

class OrderDetailService
{
    public function store(array $data)
    {
        return OrderDetail::query()->create($data);
    }
}

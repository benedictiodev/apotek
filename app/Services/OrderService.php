<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;

class OrderService
{
    public function getOrderLatest(User $user)
    {
        return Order::query()
            ->where('company_id', $user->company_id)
            ->where('date_time', 'like', Carbon::now()->toDateString() . '%')
            ->latest()->first();
    }

    public function store(array $data)
    {
        return Order::query()->create($data);
    }

    public function getOrderById(int $id)
    {
        return Order::query()->with(["User", 'User.company', "Orders", "Orders.Product"])->findOrFail($id);
    }
}

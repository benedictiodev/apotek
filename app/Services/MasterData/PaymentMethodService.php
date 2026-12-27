<?php

namespace App\Services\MasterData;

use App\Models\MasterPaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PaymentMethod
{
    public function __construct(protected User $user)
    {
        $user = Auth::user();
    }

    public function getPaymentMethods()
    {
        return MasterPaymentMethod::query()
            ->where('company_id', $this->user->company_id)
            ->get();
    }
}

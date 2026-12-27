<?php

namespace App\Services\MasterData;

use App\Models\ProductDetail;

class ProductDetailService
{
    public function getProductDetail(int $id)
    {
        return ProductDetail::query()->with(["Uom"])->findOrFail($id);
    }
}

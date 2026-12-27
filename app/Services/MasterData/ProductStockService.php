<?php

namespace App\Services\MasterData;

use App\Models\ProductStock;
use App\Models\User;

class ProductStockService
{
    public function getProductStock(int $id)
    {
        return ProductStock::query()->findOrFail($id);
    }

    public function update(int $id, array $data)
    {
        $productStock = ProductStock::query()->findOrFail($id);

        return $productStock->update($data);
    }
}

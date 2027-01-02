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

    public function getProductStockWithLockForUpdate(int $id, int $product_id)
    {
        return ProductStock::where('id', $id)
            ->where('product_id', $product_id)
            ->lockForUpdate()
            ->first();
    }

    public function decrementStock(int $id, int $quantity_on_base_uom)
    {
        return ProductStock::where('id', $id)->decrement('stock', $quantity_on_base_uom);
    }
}

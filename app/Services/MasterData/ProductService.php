<?php

namespace App\Services\MasterData;

use App\Models\Product;
use App\Models\User;

class ProductService
{
    public function getSearch(User $user, string $search)
    {
        return Product::query()
            ->select('products.id', 'products.code', 'products.name')
            ->with(['ProductDetail', 'ProductDetail.Uom', 'Stock' => function ($query) {
                $query->where('stock', '>', 0);
            }])
            ->where('products.company_id', $user->company_id)
            ->where(function ($querySearch) use ($search) {
                $querySearch->where("products.name", "like", "%$search%")
                    ->orWhere("products.code", "like", "%$search%");
            })
            ->get();
    }

    public function getProduct(int $id)
    {
        return Product::query()->findOrFail($id);
    }
}

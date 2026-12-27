<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MasterData\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{

    public function __construct(protected ProductService $productService)
    {
        $productService = $this->productService;
    }

    public function search(Request $request): JsonResponse
    {
        $validate = $request->validate([
            "search" => "required|string"
        ]);

        return response()->json([
            "status" => true,
            "message" => "Berhasil mendapatkan data berdasarkan {$validate['search']}",
            "data" => $this->productService->getSearch($request->user(), $validate["search"]),
        ]);
    }
}

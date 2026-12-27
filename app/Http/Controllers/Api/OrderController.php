<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderDetail;
use App\Services\CashInService;
use App\Services\CashMonthlyService;
use App\Services\MasterData\ProductDetailService;
use App\Services\MasterData\ProductService;
use App\Services\MasterData\ProductStockService;
use App\Services\OrderDetailService;
use App\Services\OrderService;
use App\Services\StockLogService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected ProductDetailService $productDetailService,
        protected ProductService $productService,
        protected OrderDetailService $orderDetailService,
        protected ProductStockService $productStockService,
        protected StockLogService $stockLogService,
        protected CashInService $cashInService,
        protected CashMonthlyService $cashMonthlyService,
    ) {
        $orderService = $this->orderService;
        $productDetailService = $this->productDetailService;
        $productService = $this->productService;
        $orderDetailService = $this->orderDetailService;
        $productStockService = $this->productStockService;
        $stockLogService = $this->stockLogService;
        $cashInService = $this->cashInService;
        $cashMonthlyService = $this->cashMonthlyService;
    }

    public function store(Request $request)
    {
        try {
            $validate = $request->validate([
                'customer_id' => ['nullable', 'integer', 'exists:master_customers,id'],
                'payment_method' => ['required', 'string'],

                'items' => ['required', 'array', 'min:1'],

                'items.*.product_id' => ['required', 'integer'],
                'items.*.batch_id' => ['required', 'integer'],
                'items.*.product_detail_id' => ['required', 'integer'],
                'items.*.quantity' => ['required', 'integer', 'min:1'],

                'items.*.price' => ['required', 'numeric', 'min:0'],
                'items.*.total_price' => ['required', 'numeric', 'min:0'],

                'total_price_item' => ['required', 'numeric', 'min:0'],
                'total_payment' => ['required', 'numeric', 'min:0'],
                'payment' => ['required', 'numeric', 'min:0'],
                'change' => ['required', 'numeric', 'min:0'],
            ]);

            $user = $request->user();
            $latest_order = $this->orderService->getOrderLatest($user);
            $next_sequence = $latest_order ? $latest_order->sequence + 1 : 1;
            $id_order = Carbon::now()->format('Ymd') . str_pad($next_sequence, 4, '0', STR_PAD_LEFT);

            DB::beginTransaction();
            $profit = 0;
            $order_detail = [];
            $temp = [];
            foreach ($validate["items"] as $key => $item) {
                $product_detail = $this->productDetailService->getProductDetail($item["product_detail_id"]);
                $product = $this->productService->getProduct($item["product_id"]);

                $temp[$key]["product_detail_id"] = $product_detail;
                $temp[$key]["product"] = $product_detail;

                $quantity_on_base_uom = $item["quantity"] * $product_detail->contains;
                $total_discount = $item["total_price"] * (0) / 100;
                $fix_amount = $item["total_price"] - $total_discount;
                $base_price = $product->purchase_price * $quantity_on_base_uom;

                $order_detail[] = [
                    'product_id' => $item["product_id"],
                    'product_detail_id' => $item["product_detail_id"],
                    'product_stok_id' => $item["batch_id"],
                    'uom' => $product_detail->Uom->name,
                    'quantity_on_base_uom' => $quantity_on_base_uom,
                    'price' => $item["price"],
                    'quantity' => $item["quantity"],
                    'total_price' => $item["total_price"],
                    'discount' => 0,
                    'total_discount' => $total_discount,
                    'amount' => $item["total_price"],
                    'discount_order' => 0,
                    'total_discount_order' => $item["total_price"] * (0) / 100,
                    'fix_amount' => $item["total_price"] - 0,
                    'base_price' => $base_price,
                    'purchase_price' => $product->purchase_price,
                    'profit' => $fix_amount - $base_price,
                ];

                $profit += $fix_amount - $base_price;

                $product_stock = $this->productStockService->getProductStock($item["batch_id"]);

                $product_stock->update([
                    "stock" => $product_stock->stock - $quantity_on_base_uom
                ]);
            }

            $store = $this->orderService->store([
                'id_order' => $id_order,
                'sequence' => $next_sequence,
                'customer_id' => null,
                'cashier_id' => $user->id,
                'date_time' => now(),
                'total_price_item' => $validate["total_price_item"],
                'discount' => 0,
                'total_discount' => 0,
                'tax' => 0,
                'total_tax' => 0,
                'total_payment' => $validate['total_payment'],
                'payment' => $validate['payment'],
                'change' => $validate['change'],
                'profit' => $profit,
                'payment_method' => $validate['payment_method'],
                'status' => 'done',
                'remarks' => '',
                'company_id' => $user->company_id,
            ]);

            foreach ($order_detail as $item) {
                $item['order_id'] = $store->id;
                $store_order_detail = $this->orderDetailService->store($item);

                $product_stock = $this->productStockService->getProductStock($store_order_detail->product_stok_id);

                $balance_after = $product_stock["stock"] - $store_order_detail->quantity_on_base_uom;

                $this->stockLogService->store([
                    'product_id' => $store_order_detail->product_id,
                    'product_stock_id' => $store_order_detail->product_stok_id,
                    'user_id' => $user->id,
                    'type' => 'SALE',
                    'qty_change' => -$store_order_detail->quantity_on_base_uom,
                    'balance_after' => $balance_after,
                    'reference_type' => OrderDetail::class,
                    'reference_id' => $store_order_detail->id,
                    'note' => 'Penjualan Order: ' . $store_order_detail->id_order
                ]);
            }


            $this->cashInService->store([
                'company_id' => $user->company_id,
                'fund' => $validate['total_payment'],
                'remark' => null,
                'date_time' => Carbon::now()->toDateTimeString(),
                'type' => $validate['payment_method'],
                'order_id' => $store->id,
                'remarks_from_master' => null,
            ]);

            $cash_monthly = $this->cashMonthlyService->getCashMonthlyToday($user);

            if ($cash_monthly) {
                $cash_monthly->update([
                    "kredit" => (int) $cash_monthly->kredit + $validate['total_payment'],
                    "amount" => (int) $cash_monthly->amount + $validate['total_payment'],
                    "total_amount" => (int) $cash_monthly->total_amount + $validate['total_payment'],
                ]);
            } else {
                $this->cashMonthlyService->store([
                    "company_id" => $user->company_id,
                    "debit" => 0,
                    "kredit" => $validate['total_payment'],
                    "amount" => $validate['total_payment'],
                    "total_amount" => $validate['total_payment'],
                    "date" => Carbon::now()->toDateString()
                ]);
            }

            if ($store) {
                DB::commit();

                return response()->json([
                    "status" => true,
                    "message" => "Order berhasil dibuat.",
                    "data" => $store
                ]);
            }
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                "status" => false,
                "message" => "Order gagal dibuat.",
                "error" => $e->getMessage()
            ], 500);
        }
    }

    public function getOrderById(int $id)
    {
        $order = $this->orderService->getOrderById($id);
        return response()->json([
            "status" => true,
            "message" => "Order berhasil diambil.",
            "data" => $order
        ]);
    }
}

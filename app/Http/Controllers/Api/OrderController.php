<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OrderValidationException;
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
use Illuminate\Validation\ValidationException;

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
            $order_discount_percent = (float) ($validate['discounts'] ?? 0);

            foreach ($validate["items"] as $key => $item) {
                $product = $this->productService->getProduct($item["product_id"]);
                $product_detail = $this->productDetailService->getProductDetail($item["product_detail_id"]);
                $product_stock = $this->productStockService->getProductStockWithLockForUpdate($item["batch_id"], $item["product_id"]);

                if (!$product || !$product_detail || !$product_stock) {
                    throw new OrderValidationException('Data produk pada order tidak valid.');
                }

                $quantity = (int) $item["quantity"];
                $price = (int) $item["price"];

                $total_price = $price * $quantity;
                $quantity_on_base_uom = (int) round($item["quantity"] * (float)$product_detail->contains);

                // Nilai neto baris setelah diskon item (diskon master produk utk retail,
                // diskon supplier yang diinput user utk company supplier).
                $amount = (int) $item["total_price"];
                $base_price = ((int) ($product->purchase_price ?? 0)) * $quantity_on_base_uom;

                $product_discount = (float) ($item["discount"] ?? 0);

                $total_discount_order = (int) round($amount * $order_discount_percent / 100);
                $fix_amount = $amount - $total_discount_order;
                $item_profit = $fix_amount - (int) round($base_price);


                $order_detail[] = [
                    'product_id' => $item["product_id"],
                    'product_detail_id' => $item["product_detail_id"],
                    'product_stok_id' => $item["batch_id"],
                    'uom' => $product_detail->Uom->name,
                    'quantity_on_base_uom' => $quantity_on_base_uom,
                    'price' => $price,
                    'quantity' => $quantity,
                    'total_price' => $total_price,
                    'discount' => $product_discount,
                    'total_discount' => (int) round($total_price * $product_discount / 100),
                    'amount' => $amount,
                    'discount_order' => $order_discount_percent,
                    'total_discount_order' => $total_discount_order,
                    'fix_amount' => $fix_amount,
                    'base_price' => $base_price,
                    'purchase_price' => $product->purchase_price,
                    'profit' => $item_profit,
                ];

                $profit += $item_profit;

                // Validasi stok cukup lalu kurangi stok secara atomik (baris sudah dikunci).
                if ((int) $product_stock->stock < $quantity_on_base_uom) {
                    throw new OrderValidationException('Stok produk ' . $product->name . ' tidak mencukupi.');
                }

                $this->productStockService->decrementStock($product_stock->id, $quantity_on_base_uom);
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

                $balance_after = $this->productStockService->getProductStock($store_order_detail->product_stok_id)->stock;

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
        } catch (Exception | ValidationException | OrderValidationException $e) {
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

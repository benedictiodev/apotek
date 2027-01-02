<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderValidationException;
use App\Models\CashIn;
use App\Models\CashMonthly;
use App\Models\CashOut;
use App\Models\MasterPaymentMethod;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnDetail;
use App\Models\OrderReturnExchangeDetail;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductStock;
use App\Models\StockLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderReturnController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureRetail();

        $data = OrderReturn::query()
            ->with(['Order', 'User', 'Details', 'ExchangeDetails'])
            ->where('company_id', Auth::user()->company_id);

        if ($request->filled('periode')) {
            $data->where('date_time', 'like', $request->periode . '%');
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $data->where(function ($query) use ($search) {
                $query->where('return_number', 'like', '%' . $search . '%')
                    ->orWhereHas('Order', function ($orderQuery) use ($search) {
                        $orderQuery->where('id_order', 'like', '%' . $search . '%');
                    });
            });
        }

        $data->orderBy('date_time', 'desc')->orderBy('id', 'desc');

        return view('dashboard.order.return.index', [
            'data' => $data->paginate(10)->withQueryString(),
        ]);
    }

    public function create(Request $request, ?int $order = null)
    {
        $this->ensureRetail();

        $orderId = $order ?: $request->input('order_id');
        $selectedOrder = null;
        $returnedByDetail = collect();
        $maxRefund = 0;

        if ($orderId) {
            $selectedOrder = Order::query()
                ->with(['Orders.Product', 'Orders.Stock', 'Customer'])
                ->where('company_id', Auth::user()->company_id)
                ->where('status', 'done')
                ->where(function ($query) use ($orderId) {
                    $query->where('id', $orderId)->orWhere('id_order', $orderId);
                })
                ->first();

            if ($selectedOrder) {
                $returnedByDetail = OrderReturnDetail::query()
                    ->selectRaw('order_detail_id, SUM(quantity) as returned_qty, SUM(refund_amount) as returned_amount, SUM(profit_reversed) as returned_profit, SUM(quantity_on_base_uom) as returned_base_qty')
                    ->whereIn('order_detail_id', $selectedOrder->Orders->pluck('id'))
                    ->groupBy('order_detail_id')
                    ->get()
                    ->keyBy('order_detail_id');

                $maxRefund = max(0, $selectedOrder->total_payment - (int) OrderReturn::query()
                    ->where('order_id', $selectedOrder->id)
                    ->sum('total_refund'));
            }
        }

        $paymentMethods = MasterPaymentMethod::query()
            ->where('company_id', Auth::user()->company_id)
            ->orderBy('name')
            ->get();

        return view('dashboard.order.return.create', [
            'selectedOrder' => $selectedOrder,
            'returnedByDetail' => $returnedByDetail,
            'maxRefund' => $maxRefund,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureRetail();

        $validate = $request->validate([
            'order_id' => 'required|integer',
            'return_type' => 'required|in:' . OrderReturn::TYPE_CASH . ',' . OrderReturn::TYPE_EXCHANGE,
            'reason' => 'required|string|max:1000',
            'refund_method' => 'nullable|string|max:255',
            'return_qty' => 'required|array|min:1',
            'return_qty.*' => 'required|integer|min:0',
            'exchange' => 'nullable|array',
            'exchange.*.product_id' => 'required|integer',
            'exchange.*.product_detail_id' => 'required|integer',
            'exchange.*.batch_id' => 'required|integer',
            'exchange.*.quantity' => 'required|integer|min:1',
        ]);

        $transactionStarted = false;

        try {
            DB::beginTransaction();
            $transactionStarted = true;

            $order = Order::query()
                ->where('company_id', Auth::user()->company_id)
                ->where('status', 'done')
                ->where('id', $validate['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $orderDetails = $order->Orders()->get()->keyBy('id');
            $returnedByDetail = OrderReturnDetail::query()
                ->selectRaw('order_detail_id, SUM(quantity) as returned_qty, SUM(refund_amount) as returned_amount, SUM(profit_reversed) as returned_profit, SUM(quantity_on_base_uom) as returned_base_qty')
                ->whereIn('order_detail_id', $orderDetails->keys())
                ->groupBy('order_detail_id')
                ->get()
                ->keyBy('order_detail_id');

            $previousTotalRefund = (int) OrderReturn::query()
                ->where('order_id', $order->id)
                ->sum('total_refund');
            $maxRefund = max(0, $order->total_payment - $previousTotalRefund);

            $returnLines = [];
            $totalRefund = 0;
            $totalProfitReversed = 0;

            foreach ($validate['return_qty'] as $orderDetailId => $qty) {
                if ($qty <= 0) {
                    continue;
                }

                $detail = $orderDetails->get((int) $orderDetailId);
                if (!$detail) {
                    throw new OrderValidationException('Item order tidak valid.');
                }

                $previous = $returnedByDetail->get($detail->id);
                $returnedQty = (int) ($previous->returned_qty ?? 0);
                $remainingQty = $detail->quantity - $returnedQty;

                if ($qty > $remainingQty) {
                    throw new OrderValidationException('Jumlah retur ' . ($detail->Product->name ?? 'produk') . ' melebihi sisa yang bisa diretur (' . $remainingQty . ').');
                }

                $remainingAmount = max(0, $detail->fix_amount - (int) ($previous->returned_amount ?? 0));
                $remainingBaseQty = max(0, $detail->quantity_on_base_uom - (int) ($previous->returned_base_qty ?? 0));
                $isFullLine = $qty === $remainingQty;

                $refundAmount = $isFullLine
                    ? $remainingAmount
                    : min($remainingAmount, (int) round($detail->fix_amount * $qty / $detail->quantity));
                $profitReversed = $isFullLine
                    ? ($detail->profit - (int) ($previous->returned_profit ?? 0))
                    : (int) round($detail->profit * $qty / $detail->quantity);
                $qtyOnBaseUom = $isFullLine
                    ? $remainingBaseQty
                    : (int) round($detail->quantity_on_base_uom * $qty / $detail->quantity);

                $returnLines[] = [
                    'detail' => $detail,
                    'quantity' => $qty,
                    'quantity_on_base_uom' => $qtyOnBaseUom,
                    'refund_amount' => $refundAmount,
                    'profit_reversed' => $profitReversed,
                ];

                $totalRefund += $refundAmount;
                $totalProfitReversed += $profitReversed;
            }

            if (empty($returnLines)) {
                throw new OrderValidationException('Minimal satu produk harus diisi jumlah returnya.');
            }

            if ($totalRefund > $maxRefund) {
                throw new OrderValidationException('Total nilai retur melebihi sisa pembayaran order (' . format_rupiah($maxRefund) . ').');
            }

            $isExchange = $validate['return_type'] === OrderReturn::TYPE_EXCHANGE;
            $exchangeLines = [];
            $exchangeTotal = 0;

            if ($isExchange) {
                if (empty($validate['exchange'])) {
                    throw new OrderValidationException('Tukar barang wajib memilih minimal satu produk pengganti.');
                }

                foreach ($validate['exchange'] as $index => $item) {
                    $product = Product::query()
                        ->where('id', $item['product_id'])
                        ->where('company_id', Auth::user()->company_id)
                        ->first();
                    $productDetail = ProductDetail::query()
                        ->where('id', $item['product_detail_id'])
                        ->where('product_id', $item['product_id'])
                        ->first();
                    $stock = ProductStock::query()
                        ->where('id', $item['batch_id'])
                        ->where('product_id', $item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product || !$productDetail || !$stock) {
                        throw new OrderValidationException('Produk tukar pada baris ' . ($index + 1) . ' tidak valid.');
                    }

                    $quantity = (int) $item['quantity'];
                    $qtyOnBaseUom = (int) round($quantity * (float) $productDetail->contains);
                    if ($qtyOnBaseUom <= 0 || (int) $stock->stock < $qtyOnBaseUom) {
                        throw new OrderValidationException('Stok produk tukar ' . $product->name . ' tidak mencukupi.');
                    }

                    $price = (int) $productDetail->price;
                    $totalPrice = $price * $quantity;
                    $basePrice = (int) round((int) $product->purchase_price * $qtyOnBaseUom);

                    $exchangeLines[] = [
                        'product' => $product,
                        'product_detail' => $productDetail,
                        'stock' => $stock,
                        'quantity' => $quantity,
                        'quantity_on_base_uom' => $qtyOnBaseUom,
                        'price' => $price,
                        'total_price' => $totalPrice,
                        'base_price' => $basePrice,
                        'profit' => $totalPrice - $basePrice,
                    ];

                    $exchangeTotal += $totalPrice;
                }

            }

            $cashRefund = $isExchange ? max(0, $totalRefund - $exchangeTotal) : $totalRefund;
            $cashTopup = $isExchange ? max(0, $exchangeTotal - $totalRefund) : 0;
            $refundMethod = null;

            if ($cashRefund > 0 || $cashTopup > 0) {
                if (empty($validate['refund_method'])) {
                    throw new OrderValidationException($cashTopup > 0
                        ? 'Metode pembayaran kekurangan wajib dipilih.'
                        : 'Metode pengembalian uang wajib dipilih.');
                }

                $refundMethod = MasterPaymentMethod::query()
                    ->where('company_id', Auth::user()->company_id)
                    ->where('name', $validate['refund_method'])
                    ->first();

                if (!$refundMethod) {
                    throw new OrderValidationException('Metode pembayaran tidak valid.');
                }
            }

            $today = Carbon::now();
            $lastReturn = OrderReturn::query()
                ->where('company_id', Auth::user()->company_id)
                ->where('date_time', 'like', $today->toDateString() . '%')
                ->orderBy('sequence', 'desc')
                ->first();
            $nextSequence = $lastReturn ? $lastReturn->sequence + 1 : 1;
            $returnNumber = 'RTN' . $today->format('Ymd') . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);

            $orderReturn = OrderReturn::create([
                'return_number' => $returnNumber,
                'sequence' => $nextSequence,
                'order_id' => $order->id,
                'company_id' => Auth::user()->company_id,
                'user_id' => Auth::id(),
                'date_time' => $today->toDateTimeString(),
                'return_type' => $isExchange ? OrderReturn::TYPE_EXCHANGE : OrderReturn::TYPE_CASH,
                'refund_method' => $refundMethod?->name,
                'total_refund' => $totalRefund,
                'exchange_total' => $exchangeTotal,
                'cash_refund' => $cashRefund,
                'cash_topup' => $cashTopup,
                'reason' => $validate['reason'],
                'status' => 'done',
            ]);

            foreach ($returnLines as $line) {
                $detail = $line['detail'];
                // Order lama mungkin tidak menyimpan product_stok_id; gunakan batch produk yang tersedia.
                $stockId = $detail->product_stok_id
                    ?: ProductStock::where('product_id', $detail->product_id)->orderBy('id')->value('id');
                if (!$stockId) {
                    throw new OrderValidationException('Batch stok produk ' . ($detail->Product->name ?? 'produk') . ' tidak ditemukan.');
                }

                $stock = ProductStock::where('id', $stockId)->lockForUpdate()->firstOrFail();
                $stock->increment('stock', $line['quantity_on_base_uom']);

                $returnDetail = OrderReturnDetail::create([
                    'order_return_id' => $orderReturn->id,
                    'order_detail_id' => $detail->id,
                    'product_id' => $detail->product_id,
                    'product_detail_id' => $detail->product_detail_id,
                    'product_stok_id' => $stock->id,
                    'uom' => $detail->uom,
                    'quantity' => $line['quantity'],
                    'quantity_on_base_uom' => $line['quantity_on_base_uom'],
                    'refund_amount' => $line['refund_amount'],
                    'profit_reversed' => $line['profit_reversed'],
                ]);

                StockLog::create([
                    'product_id' => $detail->product_id,
                    'product_stock_id' => $stock->id,
                    'user_id' => Auth::id(),
                    'type' => 'RETURN',
                    'qty_change' => $line['quantity_on_base_uom'],
                    'balance_after' => (int) ProductStock::where('id', $detail->product_stok_id)->value('stock'),
                    'reference_type' => OrderReturnDetail::class,
                    'reference_id' => $returnDetail->id,
                ]);
            }

            foreach ($exchangeLines as $line) {
                $line['stock']->decrement('stock', $line['quantity_on_base_uom']);

                $exchangeDetail = OrderReturnExchangeDetail::create([
                    'order_return_id' => $orderReturn->id,
                    'product_id' => $line['product']->id,
                    'product_detail_id' => $line['product_detail']->id,
                    'product_stok_id' => $line['stock']->id,
                    'uom' => $line['product_detail']->Uom->name,
                    'quantity' => $line['quantity'],
                    'quantity_on_base_uom' => $line['quantity_on_base_uom'],
                    'price' => $line['price'],
                    'total_price' => $line['total_price'],
                    'base_price' => $line['base_price'],
                    'profit' => $line['profit'],
                ]);

                StockLog::create([
                    'product_id' => $line['product']->id,
                    'product_stock_id' => $line['stock']->id,
                    'user_id' => Auth::id(),
                    'type' => 'EXCHANGE',
                    'qty_change' => -$line['quantity_on_base_uom'],
                    'balance_after' => (int) ProductStock::where('id', $line['stock']->id)->value('stock'),
                    'reference_type' => OrderReturnExchangeDetail::class,
                    'reference_id' => $exchangeDetail->id,
                ]);
            }

            if ($cashRefund > 0) {
                CashOut::create([
                    'company_id' => Auth::user()->company_id,
                    'fund' => $cashRefund,
                    'remark' => null,
                    'date_time' => $today->toDateTimeString(),
                    'type' => $refundMethod->name,
                    'order_return_id' => $orderReturn->id,
                    'remarks_from_master' => 'Retur Order: ' . $order->id_order . ' (' . $returnNumber . ')',
                ]);

                $cashMonthly = CashMonthly::query()
                    ->where('company_id', Auth::user()->company_id)
                    ->where('date', $today->toDateString())
                    ->first();

                if ($cashMonthly) {
                    CashMonthly::where('id', $cashMonthly->id)->update([
                        'debit' => (int) $cashMonthly->debit + $cashRefund,
                        'amount' => (int) $cashMonthly->amount - $cashRefund,
                        'total_amount' => (int) $cashMonthly->total_amount - $cashRefund,
                    ]);
                } else {
                    CashMonthly::create([
                        'company_id' => Auth::user()->company_id,
                        'debit' => $cashRefund,
                        'kredit' => 0,
                        'amount' => 0 - $cashRefund,
                        'total_amount' => 0 - $cashRefund,
                        'date' => $today->toDateString(),
                    ]);
                }
            } elseif ($cashTopup > 0) {
                CashIn::create([
                    'company_id' => Auth::user()->company_id,
                    'fund' => $cashTopup,
                    'remarks' => null,
                    'date_time' => $today->toDateTimeString(),
                    'type' => $refundMethod->name,
                    'order_id' => $order->id,
                    'order_return_id' => $orderReturn->id,
                    'remarks_from_master' => 'Kekurangan tukar barang retur order: ' . $order->id_order . ' (' . $returnNumber . ')',
                ]);

                $cashMonthly = CashMonthly::query()
                    ->where('company_id', Auth::user()->company_id)
                    ->where('date', $today->toDateString())
                    ->first();

                if ($cashMonthly) {
                    CashMonthly::where('id', $cashMonthly->id)->update([
                        'kredit' => (int) $cashMonthly->kredit + $cashTopup,
                        'amount' => (int) $cashMonthly->amount + $cashTopup,
                        'total_amount' => (int) $cashMonthly->total_amount + $cashTopup,
                    ]);
                } else {
                    CashMonthly::create([
                        'company_id' => Auth::user()->company_id,
                        'debit' => 0,
                        'kredit' => $cashTopup,
                        'amount' => $cashTopup,
                        'total_amount' => $cashTopup,
                        'date' => $today->toDateString(),
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('dashboard.order.return.show', ['id' => $orderReturn->id])
                ->with('success', 'Retur ' . $returnNumber . ' berhasil disimpan.');
        } catch (ValidationException $error) {
            if ($transactionStarted) {
                DB::rollBack();
            }
            throw $error;
        } catch (OrderValidationException $error) {
            if ($transactionStarted) {
                DB::rollBack();
            }
            return redirect()->back()->withInput()->with('failed', $error->getMessage());
        } catch (ModelNotFoundException $error) {
            if ($transactionStarted) {
                DB::rollBack();
            }
            throw $error;
        } catch (Exception $error) {
            if ($transactionStarted) {
                DB::rollBack();
            }
            Log::error('Gagal menyimpan retur order: ' . $error->getMessage(), ['exception' => $error]);
            return redirect()->back()->withInput()->with('failed', 'Gagal menyimpan retur order.');
        }
    }

    public function show(int $id)
    {
        $this->ensureRetail();

        $return = $this->findReturn($id)
            ->load(['Order', 'User', 'Details.Product', 'Details.Stock', 'ExchangeDetails.Product', 'ExchangeDetails.Stock']);

        return view('dashboard.order.return.show', [
            'orderReturn' => $return,
        ]);
    }

    public function printReceipt(int $id)
    {
        $this->ensureRetail();

        $return = $this->findReturn($id)
            ->load(['Order', 'User', 'Details.Product', 'ExchangeDetails.Product']);

        return view('dashboard.print-return', compact('return'));
    }

    private function findReturn(int $id): OrderReturn
    {
        return OrderReturn::query()
            ->where('company_id', Auth::user()->company_id)
            ->findOrFail($id);
    }

    private function ensureRetail(): void
    {
        abort_unless(!(Auth::user()->company?->isSupplier() ?? false), 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CashIn;
use App\Models\CashMonthly;
use App\Models\MasterCustomer;
use App\Models\MasterPaymentMethod;
use App\Models\MasterPaymentTerm;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderReturnDetail;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductStock;
use App\Models\StockLog;
use App\Services\ThermalPrinter\ThermalPrinterService;
use App\Exceptions\OrderValidationException;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(protected ThermalPrinterService $thermalPrinterService)
    {
        $this->thermalPrinterService = $thermalPrinterService;
    }


    public function index(Request $request)
    {
        return $this->orderList($request, false);
    }

    public function creditIndex(Request $request)
    {
        abort_unless(Auth::user()->company?->isSupplier() ?? false, 404);

        return $this->orderList($request, true);
    }

    private function orderList(Request $request, bool $creditList)
    {
        $isSupplier = Auth::user()->company?->isSupplier() ?? false;
        $isOwner = (bool) Auth::user()->is_owner;

        $data = Order::with(['Customer', 'User'])
            ->where("company_id", Auth::user()->company_id)
            ->where("status", "done");

        if (!$isSupplier) {
            $data->withSum('Orders', 'quantity')->withSum(['ReturnDetails as returned_qty'], 'quantity');
        }

        if ($isSupplier) {
            if ($creditList) {
                // Order kredit yang masih ada sisa tagihan.
                $data->where('payment_type', Order::PAYMENT_TYPE_CREDIT)
                    ->whereColumn('payment', '<', 'total_payment');
            } else {
                // Order selesai: tunai (lunas) atau kredit yang sudah terlunasi.
                $data->where(function ($query) {
                    $query->where('payment_type', Order::PAYMENT_TYPE_CASH)
                        ->orWhereNull('payment_type')
                        ->orWhereColumn('payment', '>=', 'total_payment');
                });
            }
        }

        // Supplier: tampilkan semua data secara default, tetapi tetap bisa difilter per hari.
        // Non-supplier: default tetap per hari ini.
        if ($isSupplier) {
            if ($request->filled('periode')) {
                $data->where('date_time', 'like', $request->periode . '%');
            }
        } else {
            $periode = $request->filled('periode') ? $request->periode : Carbon::now()->format('Y-m-d');
            $data->where('date_time', 'like', $periode . '%');
        }

        if ($request->filled('q')) {
            $data->where('id_order', 'like', '%' . $request->q . '%');
        }

        $data->orderBy('date_time', 'desc');

        $total = $isOwner ? (clone $data)->sum('total_payment') : 0;

        $listTitle = $isSupplier
            ? ($creditList ? 'Daftar Order Kredit' : 'Daftar Order Selesai / Tunai')
            : 'Order Aktif';

        return view('dashboard.order.index', [
            'data' => $data->paginate(10),
            'total' => $total,
            'isSupplier' => $isSupplier,
            'isOwner' => $isOwner,
            'isCreditList' => $creditList,
            'listTitle' => $listTitle,
            'listRoute' => $creditList ? route('dashboard.order.credit') : route('dashboard.order.list'),
        ]);
    }

    public function create()
    {
        $customers = MasterCustomer::query()
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $paymentMethod = MasterPaymentMethod::query()
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $company = Auth::user()->company;
        $isSupplier = $company?->isSupplier() ?? false;

        $paymentTerms = MasterPaymentTerm::where('company_id', Auth::user()->company_id)
            ->orderBy('id')
            ->get();

        return view('dashboard.order.create', [
            'customers' => $customers,
            'paymentMethod' => $paymentMethod,
            'paymentTerms' => $paymentTerms,
            'isSupplier' => $isSupplier,
            'isAutoPrint' => $company?->isAutoPrintEnabled() ?? true,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $isSupplier = Auth::user()->company?->isSupplier() ?? false;
            $paymentTypeInput = $request->input('payment_type');
            $isSupplierCredit = $isSupplier && in_array($paymentTypeInput, [Order::PAYMENT_TYPE_CREDIT, 'credit_dp'], true);
            $isSupplierCreditDp = $isSupplier && $paymentTypeInput === 'credit_dp';
            $paymentInput = max(0, (int) str_replace('.', '', (string) $request->input('payment', '0')));
            $isSupplierCreditWithoutDp = $isSupplierCredit && !$isSupplierCreditDp;

            $validate = $request->validate([
                'customer_id' => $isSupplier ? 'required|exists:master_customers,id' : 'nullable|exists:master_customers,id',
                'total_price_item' => 'required',
                'discounts' => 'required',
                'tax' => 'required',
                'total_payment' => 'required',
                'payment' => $isSupplierCreditWithoutDp ? 'nullable' : 'required',
                'change' => $isSupplierCredit ? 'nullable' : 'required',
                'payment_method' => $isSupplierCreditWithoutDp ? 'nullable|string|max:255' : 'required|string|max:255',
                'payment_type' => $isSupplier ? 'required|in:cash,credit,credit_dp' : 'nullable|in:cash,credit,credit_dp',
                'delivery_date' => $isSupplier ? 'required|date' : 'nullable|date',
                'payment_term_id' => $isSupplierCredit
                    ? ['required', 'integer', Rule::exists('master_payment_terms', 'id')->where(function ($query) {
                        $query->where('company_id', Auth::user()->company_id)->whereNull('deleted_at');
                    })]
                    : ['nullable', 'integer'],
                'is_print' => 'nullable|integer|in:0,1',

                'product_id' => 'required|array|min:1',
                'product_id.*' => 'required|integer',
                'product_detail_id' => 'required|array|min:1',
                'product_detail_id.*' => 'required|integer',
                'batch_id' => 'required|array|min:1',
                'batch_id.*' => 'required|integer',
                'price' => 'required|array|min:1',
                'quantity' => 'required|array|min:1',
                'quantity.*' => 'required|integer|min:1',
                'total_price' => 'required|array|min:1',
            ]);

            $data_order = Order::where('company_id', Auth::user()->company_id)
                ->where('date_time', 'like', Carbon::now()->toDateString() . '%')
                ->orderBy('sequence', 'DESC')
                ->first();
            $next_sequence = $data_order ? $data_order->sequence + 1 : 1;
            $id_order = Carbon::now()->format('Ymd') . str_pad($next_sequence, 4, '0', STR_PAD_LEFT);;

            DB::beginTransaction();
            $transactionStarted = true;

            $totalProfit = 0;
            $InsertToOrderDetail = [];
            $orderDiscountPercent = (float) ($validate['discounts'] ?? 0);

            foreach ($request->product_id as $key => $item) {
                $dataProduct = Product::where('id', $item)
                    ->where('company_id', Auth::user()->company_id)
                    ->first();
                $dataProductDetail = ProductDetail::with(['Uom'])
                    ->where('id', $request->product_detail_id[$key])
                    ->where('product_id', $item)
                    ->first();
                $dataProductStock = ProductStock::where('id', $request->batch_id[$key])
                    ->where('product_id', $item)
                    ->lockForUpdate()
                    ->first();

                if (!$dataProduct || !$dataProductDetail || !$dataProductStock) {
                    throw new OrderValidationException('Data produk pada order tidak valid.');
                }

                $quantity = (int) $request->quantity[$key];
                $price = (int) str_replace('.', '', $request->price[$key]);

                $totalPrice = $price * $quantity;
                $quantityOnBaseUom = (int) round($quantity * (float) $dataProductDetail->contains);
                // Nilai neto baris setelah diskon item (diskon master produk utk retail,
                // diskon supplier yang diinput user utk company supplier).
                $amount = (int) str_replace('.', '', $request->total_price[$key]);
                $basePrice = ((int) ($dataProduct->purchase_price ?? 0)) * $quantityOnBaseUom;

                // Order supplier memakai diskon per produk yang diinput user, bukan diskon master produk.
                $supplierDiscount = $isSupplier ? (float) ($request->supplier_discount[$key] ?? 0) : null;
                $totalSupplierDiscount = $isSupplier ? $totalPrice * $supplierDiscount / 100 : null;
                $productDiscount = $isSupplier ? 0 : (float) ($request->discount[$key] ?? 0);

                // Diskon order diproporsikan per baris dari nilai neto baris (amount),
                // sehingga total fix_amount semua baris konsisten dengan total diskon order.
                $totalDiscountOrder = (int) round($amount * $orderDiscountPercent / 100);
                $fixAmount = $amount - $totalDiscountOrder;
                $itemProfit = $fixAmount - (int) round($basePrice);

                $InsertToOrderDetail[] = [
                    'product_id' => $item,
                    'product_detail_id' => $request->product_detail_id[$key],
                    'product_stok_id' => $request->batch_id[$key],
                    'uom' => $dataProductDetail->Uom->name,
                    'quantity_on_base_uom' => $quantityOnBaseUom,
                    'price' => $price,
                    'quantity' => $quantity,
                    'total_price' => $totalPrice,
                    'discount' => $productDiscount,
                    'total_discount' => (int) round($totalPrice * $productDiscount / 100),
                    'supplier_discount' => $supplierDiscount,
                    'total_supplier_discount' => $totalSupplierDiscount === null ? null : (int) round($totalSupplierDiscount),
                    'amount' => $amount,
                    'discount_order' => $orderDiscountPercent,
                    'total_discount_order' => $totalDiscountOrder,
                    'fix_amount' => $fixAmount,
                    'base_price' => (int) round($basePrice),
                    'purchase_price' => (int) $dataProduct->purchase_price,
                    'profit' => $itemProfit,
                ];

                $totalProfit += $itemProfit;

                // Validasi stok cukup lalu kurangi stok secara atomik (baris sudah dikunci).
                if ((int) $dataProductStock->stock < $quantityOnBaseUom) {
                    throw new OrderValidationException('Stok produk ' . $dataProduct->name . ' tidak mencukupi.');
                }

                ProductStock::where('id', $dataProductStock->id)->decrement('stock', $quantityOnBaseUom);
            }

            // Hitung jatuh tempo di server untuk order kredit (dari tanggal order + durasi tempo).
            $paymentTypeInput = $isSupplier ? ($validate['payment_type'] ?? Order::PAYMENT_TYPE_CASH) : Order::PAYMENT_TYPE_CASH;
            $paymentType = $isSupplier
                ? (($paymentTypeInput === 'credit_dp') ? Order::PAYMENT_TYPE_CREDIT : $paymentTypeInput)
                : Order::PAYMENT_TYPE_CASH;

            $paymentTerm = null;
            if ($isSupplierCredit) {
                $paymentTerm = MasterPaymentTerm::where('company_id', Auth::user()->company_id)
                    ->where('id', $validate['payment_term_id'])
                    ->first();
            }
            $dueDate = ($isSupplierCredit && $paymentTerm)
                ? $paymentTerm->calculateDueDate(now())->toDateString()
                : null;

            $totalPaymentAmount = (int) str_replace('.', '', $validate['total_payment']);
            $paymentAmount = max(0, (int) str_replace('.', '', (string) ($validate['payment'] ?? 0)));
            $changeAmount = $isSupplierCredit
                ? max(0, $paymentAmount - $totalPaymentAmount)
                : (int) str_replace('.', '', (string) ($validate['change'] ?? 0));

            $store = Order::create([
                'id_order' => $id_order,
                'sequence' => $next_sequence,
                'customer_id' => $validate['customer_id'] ?? null,
                'cashier_id' => Auth::user()->id,
                'date_time' => now(),
                'due_date' => $dueDate,
                'payment_type' => $paymentType,
                'delivery_date' => $isSupplier ? $validate['delivery_date'] : null,
                'payment_term_id' => ($isSupplierCredit && $paymentTerm) ? $paymentTerm->id : null,
                'total_price_item' => (int) str_replace('.', '', $validate['total_price_item']),
                'discount' => $validate['discounts'] ?? 0,
                'total_discount' => (int) str_replace('.', '', $request->total_discounts ?? 0),
                'tax' => $validate['tax'] ?? 0,
                'total_tax' => (int) str_replace('.', '', $request->total_tax ?? 0),
                'total_payment' => $totalPaymentAmount,
                'payment' => $paymentAmount,
                'change' => $changeAmount,
                'profit' => $totalProfit,
                'payment_method' => $validate['payment_method'] ?? '-',
                'status' => 'done',
                'remarks' => '',
                'company_id' => Auth::user()->company_id,
            ]);

            foreach ($InsertToOrderDetail as $dataOrderDetail) {
                $dataOrderDetail['order_id'] = $store->id;
                $storeDetail = OrderDetail::create($dataOrderDetail);

                // Stok sudah dikurangi di loop pertama, saldo = stok terakhir di DB.
                $balanceAfter = (int) ProductStock::where('id', $storeDetail->product_stok_id)->value('stock');

                StockLog::create([
                    'product_id' => $storeDetail->product_id,
                    'product_stock_id' => $storeDetail->product_stok_id,
                    'user_id' => Auth::id(),
                    'type' => 'SALE',
                    'qty_change' => -$storeDetail->quantity_on_base_uom,
                    'balance_after' => $balanceAfter,
                    'reference_type' => OrderDetail::class,
                    'reference_id' => $storeDetail->id,
                    'note' => 'Penjualan Order: ' . $store->id_order
                ]);
            }

            // Order supplier kredit dianggap piutang (belum lunas), jadi belum dicatat ke kas masuk / kas bulanan.
            if (!$isSupplierCredit) {
                $this->recordCashIn($store, $totalPaymentAmount, $validate['payment_method']);
            }

            if ($store) {
                DB::commit();

                if (($validate['is_print'] ?? 0) == 1) {
                    $printUrl = route('dashboard.order.print', $store->id);
                    return redirect()->route('dashboard.order.create')->with('success', "Berhasil menambahkan data order")->with('printUrl', $printUrl);
                }

                return redirect()->route('dashboard.order.create')->with('success', "Berhasil menambahkan data order");
            } else {
                DB::rollBack();
                return redirect()->route('dashboard.order.create')->with('failed', "Gagal menambahkan data order");
            }
        } catch (ValidationException $error) {
            if ($transactionStarted ?? false) {
                DB::rollBack();
            }
            throw $error;
        } catch (OrderValidationException $error) {
            if ($transactionStarted ?? false) {
                DB::rollBack();
            }
            return redirect()->route('dashboard.order.create')->with('failed', $error->getMessage());
        } catch (Exception $error) {
            if ($transactionStarted ?? false) {
                DB::rollBack();
            }
            Log::error('Gagal menyimpan order: ' . $error->getMessage(), ['exception' => $error]);
            return redirect()->route('dashboard.order.create')->with('failed', "Gagal menambahkan data order");
        }
    }

    public function showDetailOrder($id)
    {
        $order = Order::where('id', $id)->with(['Orders', 'Orders.Product', 'Orders.Stock', 'User', 'Customer'])->first();

        $isSupplier = Auth::user()->company?->isSupplier() ?? false;

        $returnedByDetail = collect();
        $hasReturnable = false;
        if (!$isSupplier && $order) {
            $returnedByDetail = OrderReturnDetail::query()
                ->selectRaw('order_detail_id, SUM(quantity) as returned_qty, SUM(refund_amount) as returned_amount')
                ->whereIn('order_detail_id', $order->Orders->pluck('id'))
                ->groupBy('order_detail_id')
                ->get()
                ->keyBy('order_detail_id');
            $hasReturnable = $order->Orders->sum('quantity') > $returnedByDetail->sum('returned_qty');
        }

        return view('dashboard.order.detail', [
            'orders' => $order,
            'isSupplier' => $isSupplier,
            'returnedByDetail' => $returnedByDetail,
            'hasReturnable' => $hasReturnable,
        ]);
    }

    public function printReceipt($id)
    {
        $order = Order::query()
            ->with(["User", "Orders", "Orders.Product", "Orders.Stock", "Customer"])
            ->findOrFail($id);

        $isSupplier = Auth::user()->company?->isSupplier() ?? false;

        if ($isSupplier) {
            return view("dashboard.print-faktur-supplier", compact("order"));
        }

        return view("dashboard.print", compact("order"));
    }

    public function settleForm(int $id)
    {
        $order = $this->findSettleableOrder($id);

        $paymentMethods = MasterPaymentMethod::query()
            ->where('company_id', Auth::user()->company_id)
            ->get();

        return view('dashboard.order.settle', [
            'order' => $order,
            'paymentMethods' => $paymentMethods,
            'remaining' => max(0, $order->total_payment - $order->payment),
        ]);
    }

    public function settle(Request $request, int $id)
    {
        $validate = $request->validate([
            'payment_amount' => 'required|string',
            'payment_method' => 'required|string|max:255',
        ]);

        $amount = (int) str_replace('.', '', $validate['payment_amount']);

        try {
            DB::beginTransaction();

            $order = $this->findSettleableOrder($id, true);
            $remaining = max(0, $order->total_payment - $order->payment);

            if ($amount <= 0 || $amount > $remaining) {
                throw new OrderValidationException('Nominal pembayaran harus lebih dari 0 dan tidak melebihi sisa tagihan (' . format_rupiah($remaining) . ').');
            }

            $totalPaid = $order->payment + $amount;
            $order->update([
                'payment' => $totalPaid,
                'payment_method' => $validate['payment_method'],
                'change' => max(0, $totalPaid - $order->total_payment),
            ]);

            $this->recordCashIn($order, $amount, $validate['payment_method']);

            DB::commit();

            $message = $totalPaid >= $order->total_payment
                ? 'Order ' . $order->id_order . ' telah selesai / lunas.'
                : 'Pembayaran order ' . $order->id_order . ' berhasil dicatat. Sisa tagihan: ' . format_rupiah($order->total_payment - $totalPaid);

            return redirect()->route('dashboard.order.credit')->with('success', $message);
        } catch (ValidationException $error) {
            DB::rollBack();
            throw $error;
        } catch (OrderValidationException $error) {
            DB::rollBack();
            return redirect()->route('dashboard.order.settle', ['id' => $id])->with('failed', $error->getMessage());
        } catch (Exception $error) {
            DB::rollBack();
            Log::error('Gagal melunasi order: ' . $error->getMessage(), ['exception' => $error]);
            return redirect()->route('dashboard.order.settle', ['id' => $id])->with('failed', 'Gagal mencatat pembayaran order.');
        }
    }

    private function findSettleableOrder(int $id, bool $lockForUpdate = false): Order
    {
        $isSupplier = Auth::user()->company?->isSupplier() ?? false;
        abort_unless($isSupplier, 404);

        $query = Order::where('company_id', Auth::user()->company_id)
            ->where('status', 'done')
            ->where('payment_type', Order::PAYMENT_TYPE_CREDIT)
            ->whereColumn('payment', '<', 'total_payment');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    private function recordCashIn(Order $order, int $amount, string $paymentMethod): void
    {
        CashIn::create([
            'company_id' => Auth::user()->company_id,
            'fund' => $amount,
            'remark' => null,
            'date_time' => Carbon::now()->toDateTimeString(),
            'type' => $paymentMethod,
            'order_id' => $order->id,
            'remarks_from_master' => null,
        ]);

        $cashMonthly = CashMonthly::where('company_id', Auth::user()->company_id)
            ->where('date', Carbon::now()->toDateString())->first();

        if ($cashMonthly) {
            CashMonthly::where('id', $cashMonthly->id)->update([
                'kredit' => (int) $cashMonthly->kredit + $amount,
                'amount' => (int) $cashMonthly->amount + $amount,
                'total_amount' => (int) $cashMonthly->total_amount + $amount,
            ]);
        } else {
            CashMonthly::create([
                'company_id' => Auth::user()->company_id,
                'debit' => 0,
                'kredit' => $amount,
                'amount' => $amount,
                'total_amount' => $amount,
                'date' => Carbon::now()->toDateString(),
            ]);
        }
    }
}

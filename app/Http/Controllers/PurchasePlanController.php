<?php

namespace App\Http\Controllers;

use App\Models\MasterSupplier;
use App\Models\MasterUom;
use App\Models\Product;
use App\Models\ProductPurchaseDetail;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchasePlanController extends Controller
{
    public function index(Request $request)
    {
        $data = PurchasePlan::query()
            ->withCount('items')
            ->where('company_id', Auth::user()->company_id)
            ->when($request->search, function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%');
            })
            ->orderByDesc('plan_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.product.purchase-plan.index', [
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validate = $request->validate([
            'title' => 'required|string|max:255',
            'plan_date' => 'required|date',
        ]);

        $plan = PurchasePlan::create([
            'title' => $validate['title'],
            'plan_date' => $validate['plan_date'],
            'status' => 'DRAFT',
            'company_id' => Auth::user()->company_id,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('dashboard.product.purchase-plan.show', $plan->id);
    }

    public function show($id)
    {
        $plan = $this->findPlan($id);
        $suppliers = MasterSupplier::query()
            ->where('company_id', Auth::user()->company_id)
            ->orderBy('name')
            ->get();

        $uoms = MasterUom::query()
            ->where('company_id', Auth::user()->company_id)
            ->orderBy('name')
            ->get();

        $items = $plan->items()->with(['product', 'supplier'])->orderBy('id')->get();

        return view('dashboard.product.purchase-plan.show', [
            'plan' => $plan,
            'items' => $items,
            'suppliers' => $suppliers,
            'uoms' => $uoms,
        ]);
    }

    public function storeItem(Request $request, $id)
    {
        $plan = $this->findPlan($id);
        if ($plan->status !== 'DRAFT') {
            return redirect()->back()->with('failed', 'Item hanya bisa diubah saat status masih Draf.');
        }

        $request->validate([
            'product_name' => 'required_without:product_id|nullable|string|max:255',
            'product_id' => 'nullable|integer',
            'stock_available' => 'required|numeric|min:0',
            'uom' => 'nullable|string|max:100',
        ]);

        $product = null;
        $name = $request->product_name;
        $code = $request->product_code;
        $uom = $request->uom;

        if ($request->product_id) {
            $product = Product::where('id', $request->product_id)
                ->where('company_id', Auth::user()->company_id)
                ->with('BaseUom')
                ->first();
            if ($product) {
                $name = $product->name;
                $code = $product->code;
                $uom = $uom ?: optional($product->BaseUom)->name;
            }
        }

        if (!$name) {
            return redirect()->back()->with('failed', 'Nama produk wajib diisi.');
        }

        PurchasePlanItem::create([
            'purchase_plan_id' => $plan->id,
            'product_id' => $product?->id,
            'product_name' => $name,
            'product_code' => $code,
            'uom' => $uom,
            'stock_available' => $request->stock_available,
            'purchase_quantity' => null,
            'quantity' => $request->stock_available, // kompatibilitas kolom lama
            'notes' => $request->notes,
        ]);

        return redirect()->route('dashboard.product.purchase-plan.show', $plan->id);
    }

    public function deleteItem($id, $itemId)
    {
        $plan = $this->findPlan($id);
        if ($plan->status !== 'DRAFT') {
            return redirect()->back()->with('failed', 'Item hanya bisa diubah saat status masih Draf.');
        }

        PurchasePlanItem::where('id', $itemId)
            ->where('purchase_plan_id', $plan->id)
            ->delete();

        return redirect()->route('dashboard.product.purchase-plan.show', $plan->id)
            ->with('success', 'Item berhasil dihapus.');
    }

    public function submitItems($id)
    {
        $plan = $this->findPlan($id);
        if ($plan->status !== 'DRAFT') {
            return redirect()->back()->with('failed', 'Rencana sudah diproses.');
        }
        if ($plan->items()->count() === 0) {
            return redirect()->back()->with('failed', 'Tambahkan minimal 1 produk sebelum submit.');
        }

        $plan->update(['status' => 'SUPPLIER_SELECTION']);

        return redirect()->route('dashboard.product.purchase-plan.show', $plan->id)
            ->with('success', 'Daftar produk disubmit. Silakan pilih supplier untuk setiap produk.');
    }

    public function finalize(Request $request, $id)
    {
        $plan = $this->findPlan($id);
        if ($plan->status !== 'SUPPLIER_SELECTION') {
            return redirect()->back()->with('failed', 'Rencana tidak dalam tahap pemilihan supplier.');
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.supplier_id' => 'nullable|integer',
            'items.*.supplier_name' => 'nullable|string|max:255',
            'items.*.purchase_quantity' => 'required|numeric|min:0.01',
            'items.*.uom' => 'nullable|string|max:100',
        ]);

        try {
            DB::beginTransaction();
            foreach ($request->items as $itemId => $payload) {
                $item = PurchasePlanItem::where('id', $itemId)
                    ->where('purchase_plan_id', $plan->id)
                    ->first();
                if (!$item) continue;

                $supplierId = $payload['supplier_id'] ?? null;
                $supplierName = trim((string)($payload['supplier_name'] ?? ''));
                $purchaseQuantity = $payload['purchase_quantity'] ?? null;
                $uom = trim((string)($payload['uom'] ?? ''));

                // if manual supplier name provided and no supplier selected, create/find master supplier
                if (!$supplierId && $supplierName !== '') {
                    $supplier = MasterSupplier::firstOrCreate(
                        [
                            'company_id' => Auth::user()->company_id,
                            'name' => $supplierName,
                        ],
                        [
                            'code' => $this->generateSupplierCode(),
                            'address' => null,
                            'phone_number' => null,
                            'email' => null,
                            'bank_account_number' => null,
                            'remarks' => 'Dibuat dari Rencana Pembelian',
                        ]
                    );
                    $supplierId = $supplier->id;
                    $supplierName = $supplier->name;
                } elseif ($supplierId) {
                    $supplier = MasterSupplier::where('id', $supplierId)
                        ->where('company_id', Auth::user()->company_id)
                        ->first();
                    $supplierName = $supplier?->name;
                } else {
                    $supplierName = null;
                }

                $item->update([
                    'supplier_id' => $supplierId ?: null,
                    'supplier_name' => $supplierName,
                    'purchase_quantity' => $purchaseQuantity,
                    'uom' => $uom !== '' ? $uom : $item->uom,
                    'quantity' => $purchaseQuantity, // sinkronkan ke kolom lama
                ]);
            }

            // ensure all items have supplier and purchase quantity
            $missing = PurchasePlanItem::where('purchase_plan_id', $plan->id)
                ->where(function ($q) {
                    $q->where(function ($q2) {
                        $q2->whereNull('supplier_id')->whereNull('supplier_name');
                    })->orWhereNull('purchase_quantity');
                })->count();
            if ($missing > 0) {
                DB::rollBack();
                return redirect()->back()->with('failed', 'Masih ada produk yang belum lengkap (supplier / jumlah beli).');
            }

            $plan->update(['status' => 'DONE']);
            DB::commit();

            return redirect()->route('dashboard.product.purchase-plan.show', $plan->id)
                ->with('success', 'Rencana pembelian selesai.');
        } catch (Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('failed', 'Gagal menyimpan supplier: ' . $e->getMessage());
        }
    }

    public function purchaseHistory($productId)
    {
        $product = Product::where('id', $productId)
            ->where('company_id', Auth::user()->company_id)
            ->firstOrFail();

        $details = ProductPurchaseDetail::query()
            ->with(['Purchase.Supplier', 'Stock'])
            ->where('product_id', $product->id)
            ->whereHas('Purchase', function ($query) {
                $query->where('company_id', Auth::user()->company_id)
                    ->where('status', 'Done');
            })
            ->get()
            ->sortByDesc(function ($item) {
                return optional($item->Purchase)->date . '-' . $item->id;
            })
            ->take(10)
            ->values()
            ->map(function ($item) {
                return [
                    'date' => optional($item->Purchase)->date,
                    'no_invoice' => optional($item->Purchase)->no_invoice,
                    'supplier' => optional(optional($item->Purchase)->Supplier)->name,
                    'quantity' => $item->quantity,
                    'uom' => $item->uom,
                    'price' => $item->price,
                    'amount' => $item->amount,
                ];
            });

        return response()->json([
            'product' => ['id' => $product->id, 'name' => $product->name, 'code' => $product->code],
            'history' => $details,
        ]);
    }

    public function print($id, Request $request)
    {
        $plan = $this->findPlan($id);
        $supplierId = $request->query('supplier_id');

        $itemsQuery = $plan->items()->with(['product', 'supplier'])->orderBy('supplier_name')->orderBy('id');
        $filterSupplier = null;
        if ($supplierId) {
            $itemsQuery->where('supplier_id', $supplierId);
            $filterSupplier = MasterSupplier::where('company_id', Auth::user()->company_id)->find($supplierId);
        }
        $items = $itemsQuery->get();

        // group by supplier for display
        $grouped = $items->groupBy(function ($item) {
            return $item->supplier_name ?: 'Tanpa Supplier';
        });

        return view('dashboard.product.purchase-plan.print', [
            'plan' => $plan,
            'items' => $items,
            'grouped' => $grouped,
            'filterSupplier' => $filterSupplier,
        ]);
    }

    private function findPlan($id): PurchasePlan
    {
        return PurchasePlan::where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->firstOrFail();
    }

    private function generateSupplierCode(): string
    {
        $prefix = 'SUP-' . date('ymd') . '-';
        $count = MasterSupplier::where('company_id', Auth::user()->company_id)
            ->where('code', 'like', $prefix . '%')->count() + 1;
        return $prefix . str_pad((string)$count, 3, '0', STR_PAD_LEFT);
    }
}

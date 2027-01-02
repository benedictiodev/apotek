<?php

namespace App\Http\Controllers;

use App\Models\CategoryProduct;
use App\Models\ClosingCycle;
use App\Models\Fund;
use App\Models\MasterPaymentMethod;
use App\Models\MasterProductCategory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderItems;
use App\Models\OrderReturn;
use App\Models\OrderReturnDetail;
use App\Models\OrderReturnExchangeDetail;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index() {
        $month = Carbon::now()->format('Y-m');

        $order_date_now = Order::where('company_id', Auth::user()->company_id)
            ->select(DB::raw("SUM(total_payment) as total_payment"))
            ->where('status', 'done')
            ->where('date_time', 'like', Carbon::now()->toDateString() . '%')
            ->first();

        $order_month_now = Order::where('company_id', Auth::user()->company_id)
            ->select(DB::raw("SUM(total_payment) as total_payment"))
            ->where('status', 'done')
            ->where('date_time', 'like', $month . '%')
            ->first();

        $order_item = OrderDetail::where('company_id', Auth::user()->company_id)
            ->select(DB::raw("SUM(quantity) as quantity"))
            ->leftJoin('orders', 'orders.id', '=', 'order_details.order_id')
            ->where('status', 'done')
            ->where('date_time', 'like', $month . '%')
            ->first();

        $order_month_now_chart = Order::where('company_id', Auth::user()->company_id)
            ->select(DB::raw("SUM(total_payment) as total_payment"), DB::raw('Date(date_time) AS date') )
            ->where('status', 'done')
            ->where('date_time', 'like', $month . '%')
            ->groupBy(DB::raw('DATE(date_time)'))
            ->orderBy(DB::raw('DATE(date_time)'), 'ASC')
            ->get();

        // Retur mengurangi penjualan, produk terjual, dan laba yang dilaporkan.
        // Tukar barang memulihkan nilai barang pengganti sebagai penjualan, sehingga
        // penurunan bersih setara dengan uang kembali (total_refund - exchange_total).
        $returnToday = (int) OrderReturn::where('company_id', Auth::user()->company_id)
            ->where('date_time', 'like', Carbon::now()->toDateString() . '%')
            ->sum('cash_refund');
        $returnMonth = (int) OrderReturn::where('company_id', Auth::user()->company_id)
            ->where('date_time', 'like', $month . '%')
            ->sum('cash_refund');
        $returnedItemMonth = (int) OrderReturnDetail::query()
            ->whereHas('OrderReturn', function ($query) use ($month) {
                $query->where('company_id', Auth::user()->company_id)
                    ->where('date_time', 'like', $month . '%');
            })
            ->sum('quantity')
            - (int) OrderReturnExchangeDetail::query()
                ->whereHas('OrderReturn', function ($query) use ($month) {
                    $query->where('company_id', Auth::user()->company_id)
                        ->where('date_time', 'like', $month . '%');
                })
                ->sum('quantity');
        $returnChart = OrderReturn::where('company_id', Auth::user()->company_id)
            ->select(DB::raw('SUM(cash_refund) as cash_refund'), DB::raw('Date(date_time) AS date'))
            ->where('date_time', 'like', $month . '%')
            ->groupBy(DB::raw('DATE(date_time)'))
            ->pluck('cash_refund', 'date');

        $result_chart_order_label = array();
        $result_chart_order_value = array();
        $index_data_chart = 0;
        for ($i = 1; $i <= (int) Carbon::now()->endOfMonth()->format('d'); $i++) {
            $days = $month . '-' . ($i < 10 ? '0' . $i : $i);
            $fund = 0;
            if ($index_data_chart < count($order_month_now_chart) && $order_month_now_chart[$index_data_chart]->date == $days) {
                $fund = $order_month_now_chart[$index_data_chart]->total_payment;
                $index_data_chart += 1;
            }
            array_push($result_chart_order_label, $i < 10 ? '0' . $i : $i);
            array_push($result_chart_order_value, max(0, $fund - (int) ($returnChart[$days] ?? 0)));
        }

        $category = MasterProductCategory::where('company_id', Auth::user()->company_id)->get();
        $product = Product::where('company_id', Auth::user()->company_id)->get();
        $fund_master = MasterPaymentMethod::where('company_id', Auth::user()->company_id)->get();

        $showCustomerSales = Auth::user()->is_owner && (Auth::user()->company?->isSupplier() ?? false);
        $customerSales = collect();
        $customer_sales_labels = [];
        $customer_sales_values = [];
        $customer_profit_values = [];

        if ($showCustomerSales) {
            $customerSales = Order::query()
                ->leftJoin('master_customers', 'master_customers.id', '=', 'orders.customer_id')
                ->where('orders.company_id', Auth::user()->company_id)
                ->where('orders.status', 'done')
                ->where('orders.date_time', 'like', $month . '%')
                ->groupBy('orders.customer_id', 'master_customers.name')
                ->selectRaw("COALESCE(master_customers.name, 'Tanpa Pelanggan') as customer_name")
                ->selectRaw("SUM(orders.total_payment) as total_sales")
                ->selectRaw("SUM(orders.profit) as total_profit")
                ->selectRaw("COUNT(orders.id) as total_orders")
                ->orderByDesc('total_sales')
                ->get();

            $customer_sales_labels = $customerSales->pluck('customer_name')->values();
            $customer_sales_values = $customerSales->pluck('total_sales')->map(fn ($v) => (int) $v)->values();
            $customer_profit_values = $customerSales->pluck('total_profit')->map(fn ($v) => (int) $v)->values();
        }

        return view('dashboard.dashboard.index', [
            'category' => count($category),
            'product' => count($product),
            'fund_master' => count($fund_master),
            'order_date_now' => max(0, (int) $order_date_now->total_payment - $returnToday),
            'order_month_now' => max(0, (int) $order_month_now->total_payment - $returnMonth),
            'order_item' => max(0, (int) $order_item->quantity - $returnedItemMonth),
            'result_chart_order_label' => $result_chart_order_label,
            'result_chart_order_value' => $result_chart_order_value,
            'showCustomerSales' => $showCustomerSales,
            'customerSales' => $customerSales,
            'customer_sales_labels' => $customer_sales_labels,
            'customer_sales_values' => $customer_sales_values,
            'customer_profit_values' => $customer_profit_values,
        ]);
    }
}

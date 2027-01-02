<?php

namespace Tests\Feature;

use App\Models\CashMonthly;
use App\Models\CashOut;
use App\Models\Company;
use App\Models\MasterCustomer;
use App\Models\MasterPaymentMethod;
use App\Models\MasterProductCategory;
use App\Models\MasterUom;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderReturn;
use App\Models\OrderReturnDetail;
use App\Models\OrderReturnExchangeDetail;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductStock;
use App\Models\StockLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetailOrderReturnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createCompany(string $name = 'Apotek Retail', string $type = Company::TYPE_RETAIL): Company
    {
        return Company::create([
            'name' => $name,
            'type' => $type,
            'type_subscription' => 'MONTHLY',
            'subscription_fee' => 100000,
            'expired_date' => now()->addMonth(),
            'grace_days_ended_at' => now()->addMonths(2),
            'address' => 'Jl. Retail No. 1',
        ]);
    }

    private function createUser(Company $company): User
    {
        return User::factory()->create([
            'company_id' => $company->id,
            'is_owner' => true,
            'is_management' => false,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function createFixtures(Company $company): array
    {
        MasterCustomer::create([
            'code' => 'CUST-' . $company->id,
            'name' => 'Pelanggan Retail',
            'company_id' => $company->id,
        ]);

        MasterPaymentMethod::create([
            'name' => 'TUNAI',
            'company_id' => $company->id,
        ]);

        MasterPaymentMethod::create([
            'name' => 'TRANSFER',
            'company_id' => $company->id,
        ]);

        $uom = MasterUom::create([
            'name' => 'PCS',
            'company_id' => $company->id,
        ]);

        $category = MasterProductCategory::create([
            'name' => 'OBAT',
            'company_id' => $company->id,
        ]);

        $makeProduct = function (string $code, string $name, int $price, int $purchasePrice, int $initialStock) use ($company, $uom, $category) {
            $product = Product::create([
                'code' => $code . '-' . $company->id,
                'name' => $name,
                'product_category_id' => $category->id,
                'stock_minimal' => 0,
                'base_uom_id' => $uom->id,
                'purchase_price' => $purchasePrice,
                'location' => 'A1',
                'company_id' => $company->id,
            ]);

            $detail = ProductDetail::create([
                'product_id' => $product->id,
                'uom_id' => $uom->id,
                'price' => $price,
                'contains' => 1,
                'discount' => 0,
            ]);

            $stock = ProductStock::create([
                'product_id' => $product->id,
                'batch' => 'B-' . $code,
                'stock' => $initialStock,
            ]);

            return compact('product', 'detail', 'stock');
        };

        return [
            'uom' => $uom,
            'category' => $category,
            'a' => $makeProduct('A', 'Paracetamol', 10000, 6000, 100),
            'b' => $makeProduct('B', 'Vitamin C', 5000, 3000, 100),
            'c' => $makeProduct('C', 'Ibuprofen', 10000, 6000, 100),
            'd' => $makeProduct('D', 'Aspirin', 7000, 4000, 100),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function createOrder(Company $company, array $items): Order
    {
        $order = Order::create([
            'id_order' => '202606100001',
            'sequence' => 1,
            'customer_id' => null,
            'cashier_id' => User::where('company_id', $company->id)->firstOrFail()->id,
            'date_time' => now(),
            'payment_type' => Order::PAYMENT_TYPE_CASH,
            'total_price_item' => collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']),
            'discount' => 0,
            'total_discount' => 0,
            'tax' => 0,
            'total_tax' => 0,
            'total_payment' => collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']),
            'payment' => collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']),
            'change' => 0,
            'profit' => collect($items)->sum(fn ($item) => ($item['price'] - $item['purchase_price']) * $item['quantity']),
            'payment_method' => 'TUNAI',
            'status' => 'done',
            'remarks' => '',
            'company_id' => $company->id,
        ]);

        foreach ($items as $item) {
            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_detail_id' => $item['product_detail_id'],
                'product_stok_id' => $item['stock_id'],
                'uom' => 'PCS',
                'quantity_on_base_uom' => $item['quantity'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'total_price' => $item['price'] * $item['quantity'],
                'discount' => 0,
                'total_discount' => 0,
                'amount' => $item['price'] * $item['quantity'],
                'discount_order' => 0,
                'total_discount_order' => 0,
                'fix_amount' => $item['price'] * $item['quantity'],
                'base_price' => $item['purchase_price'] * $item['quantity'],
                'purchase_price' => $item['purchase_price'],
                'profit' => ($item['price'] - $item['purchase_price']) * $item['quantity'],
            ]);

            ProductStock::where('id', $item['stock_id'])->decrement('stock', $item['quantity']);
        }

        return $order;
    }

    public function test_retail_partial_item_cash_return_updates_stock_cash_and_reports(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany();
        $user = $this->createUser($company);
        $fixture = $this->createFixtures($company);

        $order = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['a']['product']->id,
                'product_detail_id' => $fixture['a']['detail']->id,
                'stock_id' => $fixture['a']['stock']->id,
                'price' => 10000,
                'purchase_price' => 6000,
                'quantity' => 2,
            ],
            [
                'product_id' => $fixture['b']['product']->id,
                'product_detail_id' => $fixture['b']['detail']->id,
                'stock_id' => $fixture['b']['stock']->id,
                'price' => 5000,
                'purchase_price' => 3000,
                'quantity' => 1,
            ],
        ]);

        $this->assertSame(98, $fixture['a']['stock']->fresh()->stock);
        $this->assertSame(99, $fixture['b']['stock']->fresh()->stock);

        $detailA = OrderDetail::where('order_id', $order->id)->where('product_id', $fixture['a']['product']->id)->firstOrFail();
        $detailB = OrderDetail::where('order_id', $order->id)->where('product_id', $fixture['b']['product']->id)->firstOrFail();

        $this->actingAs($user)->get(route('dashboard.order.return.create', ['order_id' => $order->id_order]))
            ->assertOk()
            ->assertSee($order->id_order)
            ->assertSee('Uang Kembali')
            ->assertSee('Tukar Barang');
        $this->actingAs($user)->get(route('dashboard.order.return.form', ['id' => $order->id]))
            ->assertOk()
            ->assertSee($order->id_order);

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Salah produk dibeli',
            'refund_method' => 'TUNAI',
            'return_qty' => [
                $detailA->id => 1,
                $detailB->id => 0,
            ],
        ])->assertRedirect();

        $orderReturn = OrderReturn::firstOrFail();
        $this->assertMatchesRegularExpression('/^RTN202606100001$/', $orderReturn->return_number);
        $this->assertSame('cash', $orderReturn->return_type);
        $this->assertSame(10000, $orderReturn->total_refund);
        $this->assertSame(0, $orderReturn->exchange_total);
        $this->assertSame(10000, $orderReturn->cash_refund);
        $this->assertSame('Salah produk dibeli', $orderReturn->reason);

        $this->assertSame(99, $fixture['a']['stock']->fresh()->stock);
        $this->assertSame(99, $fixture['b']['stock']->fresh()->stock);

        $returnDetail = OrderReturnDetail::firstOrFail();
        $this->assertSame(1, $returnDetail->quantity);
        $this->assertSame(1, $returnDetail->quantity_on_base_uom);
        $this->assertSame(10000, $returnDetail->refund_amount);
        $this->assertSame(4000, $returnDetail->profit_reversed);

        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $fixture['a']['product']->id,
            'product_stock_id' => $fixture['a']['stock']->id,
            'type' => 'RETURN',
            'qty_change' => 1,
            'balance_after' => 99,
            'reference_type' => OrderReturnDetail::class,
            'reference_id' => $returnDetail->id,
        ]);

        $cashOut = CashOut::firstOrFail();
        $this->assertSame(10000, $cashOut->fund);
        $this->assertSame('TUNAI', $cashOut->type);
        $this->assertSame($orderReturn->id, $cashOut->order_return_id);

        $cashMonthly = CashMonthly::firstOrFail();
        $this->assertSame(10000, $cashMonthly->debit);
        $this->assertSame(-10000, $cashMonthly->amount);
        $this->assertSame(-10000, $cashMonthly->total_amount);

        // Dashboard omzet & produk terjual berkurang nilai retur.
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 15.000')
            ->assertSee('>2<', false);

        // Halaman detail order dan daftar retur menampilkan info retur.
        $this->actingAs($user)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertSee(route('dashboard.order.return.form', ['id' => $order->id]));
        $this->actingAs($user)->get(route('dashboard.order.detail', ['id' => $order->id]))
            ->assertOk()
            ->assertSee('Diretur: 1')
            ->assertSee(route('dashboard.order.return.form', ['id' => $order->id]));
        $this->actingAs($user)->get(route('dashboard.order.return.index'))
            ->assertOk()
            ->assertSee($orderReturn->return_number)
            ->assertSee('Uang Kembali');
        $this->actingAs($user)->get(route('dashboard.order.return.show', ['id' => $orderReturn->id]))
            ->assertOk()
            ->assertSee('Salah produk dibeli');
        $this->actingAs($user)->get(route('dashboard.order.return.print', ['id' => $orderReturn->id]))
            ->assertOk()
            ->assertSee('STRUK RETUR');
        $this->actingAs($user)->get(route('dashboard.finance.cash-flow-daily'))
            ->assertOk()
            ->assertSee('Lihat Retur');
    }

    public function test_retail_exchange_return_swaps_stock_without_cash_when_values_match(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany();
        $user = $this->createUser($company);
        $fixture = $this->createFixtures($company);

        $order = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['a']['product']->id,
                'product_detail_id' => $fixture['a']['detail']->id,
                'stock_id' => $fixture['a']['stock']->id,
                'price' => 10000,
                'purchase_price' => 6000,
                'quantity' => 2,
            ],
        ]);

        $detailA = OrderDetail::where('order_id', $order->id)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'exchange',
            'reason' => 'Pelanggan tukar varian',
            'return_qty' => [$detailA->id => 2],
            'exchange' => [
                [
                    'product_id' => $fixture['c']['product']->id,
                    'product_detail_id' => $fixture['c']['detail']->id,
                    'batch_id' => $fixture['c']['stock']->id,
                    'quantity' => 2,
                ],
            ],
        ])->assertRedirect();

        $orderReturn = OrderReturn::firstOrFail();
        $this->assertSame('exchange', $orderReturn->return_type);
        $this->assertSame(20000, $orderReturn->total_refund);
        $this->assertSame(20000, $orderReturn->exchange_total);
        $this->assertSame(0, $orderReturn->cash_refund);
        $this->assertNull($orderReturn->refund_method);

        $this->assertSame(100, $fixture['a']['stock']->fresh()->stock);
        $this->assertSame(98, $fixture['c']['stock']->fresh()->stock);
        $this->assertSame(0, CashOut::count());
        $this->assertSame(0, CashMonthly::count());

        $exchangeDetail = OrderReturnExchangeDetail::firstOrFail();
        $this->assertSame(2, $exchangeDetail->quantity);
        $this->assertSame(20000, $exchangeDetail->total_price);
        $this->assertSame(8000, $exchangeDetail->profit);

        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $fixture['a']['product']->id,
            'type' => 'RETURN',
            'qty_change' => 2,
        ]);
        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $fixture['c']['product']->id,
            'type' => 'EXCHANGE',
            'qty_change' => -2,
            'balance_after' => 98,
            'reference_type' => OrderReturnExchangeDetail::class,
            'reference_id' => $exchangeDetail->id,
        ]);

        // Nilai tukar setara tetap dihitung sebagai penjualan, tidak ada pengurangan omzet.
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('order_date_now', 20000)
            ->assertViewHas('order_month_now', 20000)
            ->assertViewHas('order_item', 2);
    }

    public function test_retail_exchange_return_refunds_price_difference_as_cash(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany();
        $user = $this->createUser($company);
        $fixture = $this->createFixtures($company);

        $order = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['a']['product']->id,
                'product_detail_id' => $fixture['a']['detail']->id,
                'stock_id' => $fixture['a']['stock']->id,
                'price' => 10000,
                'purchase_price' => 6000,
                'quantity' => 2,
            ],
        ]);
        $detailA = OrderDetail::where('order_id', $order->id)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'exchange',
            'reason' => 'Tukar ke produk lebih murah',
            'refund_method' => 'TRANSFER',
            'return_qty' => [$detailA->id => 2],
            'exchange' => [
                [
                    'product_id' => $fixture['d']['product']->id,
                    'product_detail_id' => $fixture['d']['detail']->id,
                    'batch_id' => $fixture['d']['stock']->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect();

        $orderReturn = OrderReturn::firstOrFail();
        $this->assertSame(20000, $orderReturn->total_refund);
        $this->assertSame(7000, $orderReturn->exchange_total);
        $this->assertSame(13000, $orderReturn->cash_refund);
        $this->assertSame('TRANSFER', $orderReturn->refund_method);
        $this->assertSame(99, $fixture['d']['stock']->fresh()->stock);

        $cashOut = CashOut::firstOrFail();
        $this->assertSame(13000, $cashOut->fund);
        $this->assertSame('TRANSFER', $cashOut->type);
        $this->assertSame($orderReturn->id, $cashOut->order_return_id);

        // Selisih uang kembali mengurangi omzet & produk terjual di dashboard.
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('order_date_now', 7000)
            ->assertViewHas('order_month_now', 7000)
            ->assertViewHas('order_item', 1);
    }

    public function test_retail_return_validations_and_supplier_access_is_blocked(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany();
        $user = $this->createUser($company);
        $fixture = $this->createFixtures($company);

        $order = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['a']['product']->id,
                'product_detail_id' => $fixture['a']['detail']->id,
                'stock_id' => $fixture['a']['stock']->id,
                'price' => 10000,
                'purchase_price' => 6000,
                'quantity' => 2,
            ],
        ]);
        $detailA = OrderDetail::where('order_id', $order->id)->firstOrFail();

        // Alasan wajib.
        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 1],
        ])->assertSessionHasErrors('reason');

        // Qty melebihi batas ditolak.
        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Salah jumlah',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 3],
        ])->assertSessionHas('failed');
        $this->assertSame(0, OrderReturn::count());
        $this->assertSame(98, $fixture['a']['stock']->fresh()->stock);

        // Metode pengembalian wajib untuk uang kembali.
        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Salah produk',
            'return_qty' => [$detailA->id => 1],
        ])->assertSessionHas('failed');

        // Nilai tukar tidak boleh melebihi nilai retur.
        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'exchange',
            'reason' => 'Tukar produk',
            'return_qty' => [$detailA->id => 1],
            'exchange' => [[
                'product_id' => $fixture['c']['product']->id,
                'product_detail_id' => $fixture['c']['detail']->id,
                'batch_id' => $fixture['c']['stock']->id,
                'quantity' => 2,
            ]],
        ])->assertSessionHas('failed');
        $this->assertSame(0, OrderReturn::count());

        // Retur pertama berhasil, retur kedua melebihi sisa ditolak.
        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Salah produk',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 1],
        ])->assertSessionHas('success');

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Retur lagi',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 2],
        ])->assertSessionHas('failed');
        $this->assertSame(1, OrderReturn::count());

        // Order milik company lain tidak bisa diretur.
        $otherCompany = $this->createCompany('Apotek Lain');
        $otherUser = $this->createUser($otherCompany);
        $this->actingAs($otherUser)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Retur lintas company',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 1],
        ])->assertNotFound();

        // Supplier tidak memiliki menu maupun akses ke seluruh rute retur.
        $supplierCompany = $this->createCompany('Supplier Only', Company::TYPE_SUPPLIER);
        $supplierUser = $this->createUser($supplierCompany);
        $return = OrderReturn::firstOrFail();

        $this->actingAs($supplierUser)->get(route('dashboard.order.return.index'))->assertNotFound();
        $this->actingAs($supplierUser)->get(route('dashboard.order.return.create'))->assertNotFound();
        $this->actingAs($supplierUser)->get(route('dashboard.order.return.show', ['id' => $return->id]))->assertNotFound();
        $this->actingAs($supplierUser)->get(route('dashboard.order.return.print', ['id' => $return->id]))->assertNotFound();
        $this->actingAs($supplierUser)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Supplier retur',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 1],
        ])->assertNotFound();
        $this->actingAs($supplierUser)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertDontSee('Daftar Retur');
    }

    public function test_retail_legacy_order_without_batch_still_returns_and_full_return_hides_button(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany();
        $user = $this->createUser($company);
        $fixture = $this->createFixtures($company);

        $order = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['a']['product']->id,
                'product_detail_id' => $fixture['a']['detail']->id,
                'stock_id' => $fixture['a']['stock']->id,
                'price' => 10000,
                'purchase_price' => 6000,
                'quantity' => 1,
            ],
        ]);
        OrderDetail::where('order_id', $order->id)->update(['product_stok_id' => null]);
        $detailA = OrderDetail::where('order_id', $order->id)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $order->id,
            'return_type' => 'cash',
            'reason' => 'Salah produk',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailA->id => 1],
        ])->assertSessionHas('success');

        $orderReturn = OrderReturn::firstOrFail();
        $this->assertSame('RTN202606100001', $orderReturn->return_number);
        $this->assertSame($fixture['a']['stock']->id, OrderReturnDetail::firstOrFail()->product_stok_id);
        $this->assertSame(100, $fixture['a']['stock']->fresh()->stock);

        $this->actingAs($user)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertDontSee(route('dashboard.order.return.form', ['id' => $order->id]));
        $this->actingAs($user)->get(route('dashboard.order.detail', ['id' => $order->id]))
            ->assertOk()
            ->assertDontSee(route('dashboard.order.return.form', ['id' => $order->id]));

        // Retur berikutnya pada hari yang sama mendapat nomor urut baru.
        $secondOrder = $this->actingAs($user)->createOrder($company, [
            [
                'product_id' => $fixture['b']['product']->id,
                'product_detail_id' => $fixture['b']['detail']->id,
                'stock_id' => $fixture['b']['stock']->id,
                'price' => 5000,
                'purchase_price' => 3000,
                'quantity' => 1,
            ],
        ]);
        $detailB = OrderDetail::where('order_id', $secondOrder->id)->firstOrFail();
        $secondOrder->update(['id_order' => '202606100002']);

        $this->actingAs($user)->post(route('dashboard.order.return.store'), [
            'order_id' => $secondOrder->id,
            'return_type' => 'cash',
            'reason' => 'Kemasan rusak',
            'refund_method' => 'TUNAI',
            'return_qty' => [$detailB->id => 1],
        ])->assertSessionHas('success');

        $this->assertSame('RTN202606100002', OrderReturn::latest('id')->firstOrFail()->return_number);
    }
}

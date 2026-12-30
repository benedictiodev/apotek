<?php

namespace Tests\Feature;

use App\Models\CashIn;
use App\Models\CashMonthly;
use App\Models\Company;
use App\Models\MasterCustomer;
use App\Models\MasterPaymentMethod;
use App\Models\MasterPaymentTerm;
use App\Models\MasterProductCategory;
use App\Models\MasterUom;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductStock;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterPaymentTermSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierOrderPaymentTest extends TestCase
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

    private function createCompany(string $name = 'Supplier Test', string $type = Company::TYPE_SUPPLIER): Company
    {
        return Company::create([
            'name' => $name,
            'type' => $type,
            'type_subscription' => 'MONTHLY',
            'subscription_fee' => 100000,
            'expired_date' => now()->addMonth(),
            'grace_days_ended_at' => now()->addMonths(2),
            'address' => 'Jl. Supplier No. 1',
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
    private function createOrderFixtures(Company $company): array
    {
        $customer = MasterCustomer::create([
            'code' => 'CUST-' . $company->id,
            'name' => 'Apotek Pelanggan',
            'company_id' => $company->id,
        ]);

        MasterPaymentMethod::create([
            'name' => 'TUNAI',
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

        $product = Product::create([
            'code' => 'PRD-' . $company->id,
            'name' => 'Paracetamol 500mg',
            'product_category_id' => $category->id,
            'stock_minimal' => 0,
            'base_uom_id' => $uom->id,
            'purchase_price' => 5000,
            'location' => 'A1',
            'company_id' => $company->id,
        ]);

        $detail = ProductDetail::create([
            'product_id' => $product->id,
            'uom_id' => $uom->id,
            'price' => 10000,
            'contains' => 1,
            'discount' => 0,
        ]);

        $stock = ProductStock::create([
            'product_id' => $product->id,
            'batch' => 'B-001',
            'stock' => 100,
        ]);

        return compact('customer', 'uom', 'category', 'product', 'detail', 'stock');
    }

    private function baseOrderPayload(array $fixture, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $fixture['customer']->id,
            'total_price_item' => '20.000',
            'discounts' => '0',
            'tax' => '0',
            'total_payment' => '20.000',
            'payment' => '20.000',
            'change' => '0',
            'payment_method' => 'TUNAI',
            'payment_type' => 'cash',
            'delivery_date' => now()->toDateString(),
            'product_id' => [$fixture['product']->id],
            'product_detail_id' => [$fixture['detail']->id],
            'batch_id' => [$fixture['stock']->id],
            'price' => ['10.000'],
            'quantity' => [2],
            'total_price' => ['20.000'],
            'supplier_discount' => [0],
            'is_print' => 0,
        ], $overrides);
    }

    public function test_new_company_automatically_gets_default_payment_terms_without_duplicates(): void
    {
        $company = $this->createCompany();

        $this->assertSame(3, MasterPaymentTerm::where('company_id', $company->id)->count());

        $this->seed(MasterPaymentTermSeeder::class);

        $this->assertSame(3, MasterPaymentTerm::where('company_id', $company->id)->count());
    }

    public function test_payment_term_crud_is_scoped_to_company(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');
        $userA = $this->createUser($companyA);
        $userB = $this->createUser($companyB);

        // Create via store.
        $response = $this->actingAs($userA)->post(route('dashboard.master-data.payment-term.store'), [
            'name' => '3 Bulan',
            'value' => 3,
            'unit' => 'month',
        ]);
        $response->assertRedirect(route('dashboard.master-data.payment-term'));

        $term = MasterPaymentTerm::where('company_id', $companyA->id)->where('name', '3 Bulan')->firstOrFail();
        $this->assertSame(3, $term->value);
        $this->assertSame('month', $term->unit);

        // Buat tempo khusus milik company B untuk memastikan isolasi data.
        $this->actingAs($userB)->post(route('dashboard.master-data.payment-term.store'), [
            'name' => 'Tempo Khusus Perusahaan B',
            'value' => 10,
            'unit' => 'day',
        ]);

        // Index hanya menampilkan milik company sendiri (company A tetap punya bawaan '2 Minggu' sendiri).
        $this->actingAs($userA)->get(route('dashboard.master-data.payment-term'))
            ->assertOk()
            ->assertSee('3 Bulan')
            ->assertSee('2 Minggu')
            ->assertDontSee('Tempo Khusus Perusahaan B');
        $this->actingAs($userB)->get(route('dashboard.master-data.payment-term'))
            ->assertOk()
            ->assertSee('Tempo Khusus Perusahaan B')
            ->assertDontSee('3 Bulan');

        // Company B tidak bisa edit / update / delete tempo milik company A.
        $this->actingAs($userB)->get(route('dashboard.master-data.payment-term.edit', ['id' => $term->id]))
            ->assertRedirect(route('dashboard.master-data.payment-term'));

        $this->actingAs($userB)->put(route('dashboard.master-data.payment-term.update', ['id' => $term->id]), [
            'name' => 'Diubah Orang Lain',
            'value' => 5,
            'unit' => 'day',
        ])->assertRedirect(route('dashboard.master-data.payment-term'))->assertSessionHas('failed');

        $this->actingAs($userB)->delete(route('dashboard.master-data.payment-term.delete', ['id' => $term->id]))
            ->assertRedirect(route('dashboard.master-data.payment-term'))->assertSessionHas('failed');

        $this->assertSame('3 Bulan', $term->fresh()->name);

        // Owner bisa update dan delete miliknya sendiri (soft delete).
        $this->actingAs($userA)->put(route('dashboard.master-data.payment-term.update', ['id' => $term->id]), [
            'name' => '45 Hari',
            'value' => 45,
            'unit' => 'day',
        ])->assertRedirect(route('dashboard.master-data.payment-term'));

        $this->assertSame('45 Hari', $term->fresh()->name);

        $this->actingAs($userA)->delete(route('dashboard.master-data.payment-term.delete', ['id' => $term->id]))
            ->assertRedirect(route('dashboard.master-data.payment-term'));

        $this->assertSoftDeleted('master_payment_terms', ['id' => $term->id]);
    }

    public function test_supplier_cash_order_requires_delivery_date_and_records_cash_in(): void
    {
        $company = $this->createCompany('Supplier Tunai');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);

        // Tanpa delivery_date harus gagal validasi.
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'delivery_date' => null,
        ]))->assertSessionHasErrors('delivery_date');

        $this->assertSame(0, Order::count());

        // Valid -> sukses, due_date null, kas masuk tercatat.
        $response = $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'cash',
            'delivery_date' => '2026-12-30',
            'due_date' => '2026-12-31', // dikirim manual pun harus diabaikan untuk tunai
        ]));
        $response->assertRedirect(route('dashboard.order.create'))->assertSessionHas('success');

        $order = Order::firstOrFail();
        $this->assertSame(Order::PAYMENT_TYPE_CASH, $order->payment_type);
        $this->assertNull($order->due_date);
        $this->assertNull($order->payment_term_id);
        $this->assertSame('2026-12-30', Carbon::parse($order->delivery_date)->toDateString());

        $this->assertSame(1, CashIn::where('order_id', $order->id)->count());
        $this->assertSame(20000, (int) CashMonthly::where('company_id', $company->id)->firstOrFail()->kredit);
        $this->assertSame(98, (int) $fixture['stock']->fresh()->stock);
    }

    public function test_supplier_credit_order_calculates_due_date_and_does_not_record_cash_in(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 1, 15, 10, 0, 0));

        $company = $this->createCompany('Supplier Kredit');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);

        $twoWeeksTerm = MasterPaymentTerm::where('company_id', $company->id)->where('name', '2 Minggu')->firstOrFail();
        $oneMonthTerm = MasterPaymentTerm::where('company_id', $company->id)->where('name', '1 Bulan')->firstOrFail();

        // Kredit wajib pilih tempo.
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => null,
            'change' => null,
            'payment_term_id' => null,
        ]))->assertSessionHasErrors('payment_term_id');

        // Kredit 2 Minggu tanpa uang dibayar -> payment 0, due_date = tanggal order + 14 hari, tanpa CashIn/CashMonthly.
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => null,
            'change' => null,
            'payment_term_id' => $twoWeeksTerm->id,
            'delivery_date' => '2026-01-20',
        ]))->assertRedirect(route('dashboard.order.create'))->assertSessionHas('success');

        $creditOrder1 = Order::latest('id')->firstOrFail();
        $this->assertSame(Order::PAYMENT_TYPE_CREDIT, $creditOrder1->payment_type);
        $this->assertSame('2026-01-29', Carbon::parse($creditOrder1->due_date)->toDateString());
        $this->assertSame('2026-01-20', Carbon::parse($creditOrder1->delivery_date)->toDateString());
        $this->assertSame($twoWeeksTerm->id, $creditOrder1->payment_term_id);
        $this->assertSame(0, (int) $creditOrder1->payment);
        $this->assertSame(0, (int) $creditOrder1->change);
        $this->assertSame(0, CashIn::count());
        $this->assertSame(0, CashMonthly::count());

        // Kredit 1 Bulan dengan uang muka sebagian -> tetap tidak masuk CashIn/CashMonthly dan kembalian 0.
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => '5.000',
            'change' => '0',
            'payment_term_id' => $oneMonthTerm->id,
        ]))->assertRedirect(route('dashboard.order.create'))->assertSessionHas('success');

        $creditOrder2 = Order::latest('id')->firstOrFail();
        $this->assertSame('2026-02-15', Carbon::parse($creditOrder2->due_date)->toDateString());
        $this->assertSame(5000, (int) $creditOrder2->payment);
        $this->assertSame(0, (int) $creditOrder2->change);
        $this->assertSame(0, CashIn::count());
        $this->assertSame(0, CashMonthly::count());

        // Stok tetap berkurang untuk order kredit (barang tetap keluar/dikirim).
        $this->assertSame(96, (int) $fixture['stock']->fresh()->stock);
    }

    public function test_credit_order_due_date_handles_end_of_month_without_overflow(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 1, 31, 8, 0, 0));

        $company = $this->createCompany('Supplier Akhir Bulan');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);

        $oneMonthTerm = MasterPaymentTerm::where('company_id', $company->id)->where('name', '1 Bulan')->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => '',
            'payment_term_id' => $oneMonthTerm->id,
        ]))->assertRedirect(route('dashboard.order.create'))->assertSessionHas('success');

        $order = Order::firstOrFail();
        $this->assertSame('2026-02-28', Carbon::parse($order->due_date)->toDateString());
    }

    public function test_credit_order_rejects_payment_term_from_another_company_or_soft_deleted(): void
    {
        $companyA = $this->createCompany('Supplier A');
        $companyB = $this->createCompany('Supplier B');
        $userA = $this->createUser($companyA);
        $fixture = $this->createOrderFixtures($companyA);

        $otherCompanyTerm = MasterPaymentTerm::where('company_id', $companyB->id)->where('name', '2 Minggu')->firstOrFail();

        $this->actingAs($userA)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment_term_id' => $otherCompanyTerm->id,
        ]))->assertSessionHasErrors('payment_term_id');

        $ownTerm = MasterPaymentTerm::where('company_id', $companyA->id)->where('name', '2 Minggu')->firstOrFail();
        $ownTerm->delete();

        $this->actingAs($userA)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment_term_id' => $ownTerm->id,
        ]))->assertSessionHasErrors('payment_term_id');

        $this->assertSame(0, Order::count());
    }

    public function test_non_supplier_order_is_unaffected(): void
    {
        $company = $this->createCompany('Apotek Retail', Company::TYPE_RETAIL);
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'customer_id' => null,
            'payment_type' => 'credit',
            'delivery_date' => null,
            'payment_term_id' => null,
        ]))->assertRedirect(route('dashboard.order.create'))->assertSessionHas('success');

        $order = Order::firstOrFail();
        $this->assertSame(Order::PAYMENT_TYPE_CASH, $order->payment_type);
        $this->assertNull($order->due_date);
        $this->assertNull($order->delivery_date);
        $this->assertSame(1, CashIn::where('order_id', $order->id)->count());
    }

    public function test_create_detail_and_print_views_display_supplier_payment_and_delivery_info(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany('Supplier Views');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);

        // Form order supplier menampilkan field baru & master tempo.
        $this->actingAs($user)->get(route('dashboard.order.create'))
            ->assertOk()
            ->assertSee('name="payment_type"', false)
            ->assertSee('name="delivery_date"', false)
            ->assertSee('name="payment_term_id"', false)
            ->assertSee('2 Minggu');

        // Buat order kredit dengan produk yang nanti di-soft-delete.
        $term = MasterPaymentTerm::where('company_id', $company->id)->where('name', '2 Minggu')->firstOrFail();
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => '',
            'payment_term_id' => $term->id,
            'delivery_date' => '2026-06-12',
        ]))->assertSessionHas('success');

        $creditOrder = Order::firstOrFail();

        // Order tunai baru -> detail & print tidak menampilkan Jatuh Tempo dan menampilkan Tunai.
        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'cash',
            'payment' => '20.000',
            'delivery_date' => '2026-06-11',
        ]))->assertSessionHas('success');

        $cashOrder = Order::where('payment_type', Order::PAYMENT_TYPE_CASH)->firstOrFail();

        // Soft delete produk setelah order dibuat -> detail & print tetap menampilkan nama produk.
        $fixture['product']->delete();

        $this->actingAs($user)->get(route('dashboard.order.detail', ['id' => $creditOrder->id]))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertSee('Kredit')
            ->assertSee('12-06-2026')
            ->assertSee('24-06-2026')
            ->assertSee('Uang Muka / Dibayar');

        $this->actingAs($user)->get(route('dashboard.order.print', ['id' => $creditOrder->id]))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertSee('Kredit')
            ->assertSee('Jatuh Tempo')
            ->assertSee('24-06-2026')
            ->assertSee('Tanggal Pengiriman');

        $this->actingAs($user)->get(route('dashboard.order.detail', ['id' => $cashOrder->id]))
            ->assertOk()
            ->assertSee('Tunai')
            ->assertSee('11-06-2026')
            ->assertDontSee('Jatuh Tempo');

        $this->actingAs($user)->get(route('dashboard.order.print', ['id' => $cashOrder->id]))
            ->assertOk()
            ->assertSee('Tanggal Pengiriman')
            ->assertSee('11-06-2026')
            ->assertDontSee('Jatuh Tempo');

        // Form order non-supplier tidak menampilkan field kredit supplier.
        $retailCompany = $this->createCompany('Retail Views', Company::TYPE_RETAIL);
        $retailUser = $this->createUser($retailCompany);
        $this->actingAs($retailUser)->get(route('dashboard.order.create'))
            ->assertOk()
            ->assertDontSee('name="payment_type"', false)
            ->assertDontSee('name="delivery_date"', false);
    }

    public function test_supplier_order_lists_separate_completed_and_outstanding_credit_orders(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany('Supplier Lists');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);
        $term = MasterPaymentTerm::where('company_id', $company->id)->where('name', '2 Minggu')->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'cash',
            'payment' => '20.000',
        ]))->assertSessionHas('success');
        $cashOrder = Order::where('payment_type', Order::PAYMENT_TYPE_CASH)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => '',
            'payment_method' => '',
            'payment_term_id' => $term->id,
        ]))->assertSessionHas('success');
        $creditOrder = Order::where('payment_type', Order::PAYMENT_TYPE_CREDIT)->where('payment', 0)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit_dp',
            'payment' => '5.000',
            'payment_term_id' => $term->id,
        ]))->assertSessionHas('success');
        $partialDpOrder = Order::where('payment_type', Order::PAYMENT_TYPE_CREDIT)->where('payment', 5000)->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit_dp',
            'payment' => '20.000',
            'payment_term_id' => $term->id,
        ]))->assertSessionHas('success');
        $settledDpOrder = Order::where('payment_type', Order::PAYMENT_TYPE_CREDIT)->where('payment', 20000)->firstOrFail();

        // Menu sidebar supplier menampilkan dua daftar terpisah.
        $this->actingAs($user)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertSee('Daftar Order Selesai / Tunai')
            ->assertSee('Daftar Order Kredit')
            ->assertSee($cashOrder->id_order)
            ->assertSee($settledDpOrder->id_order)
            ->assertDontSee($creditOrder->id_order)
            ->assertDontSee($partialDpOrder->id_order);

        $this->actingAs($user)->get(route('dashboard.order.credit'))
            ->assertOk()
            ->assertSee('Daftar Order Kredit')
            ->assertSee($creditOrder->id_order)
            ->assertSee($partialDpOrder->id_order)
            ->assertSee('Sisa Tagihan')
            ->assertDontSee($cashOrder->id_order)
            ->assertDontSee($settledDpOrder->id_order);

        // Non-supplier tidak memiliki menu/rute daftar kredit supplier.
        $retailCompany = $this->createCompany('Retail Lists', Company::TYPE_RETAIL);
        $retailUser = $this->createUser($retailCompany);
        $this->actingAs($retailUser)->get(route('dashboard.order.credit'))->assertNotFound();
        $this->actingAs($retailUser)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertDontSee('Daftar Order Kredit');
    }

    public function test_supplier_can_partially_pay_then_settle_credit_order(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 9, 0, 0));

        $company = $this->createCompany('Supplier Settle');
        $user = $this->createUser($company);
        $fixture = $this->createOrderFixtures($company);
        $term = MasterPaymentTerm::where('company_id', $company->id)->where('name', '2 Minggu')->firstOrFail();

        $this->actingAs($user)->post(route('dashboard.order.store'), $this->baseOrderPayload($fixture, [
            'payment_type' => 'credit',
            'payment' => '',
            'payment_method' => '',
            'payment_term_id' => $term->id,
        ]))->assertSessionHas('success');
        $order = Order::firstOrFail();

        $this->actingAs($user)->get(route('dashboard.order.settle', ['id' => $order->id]))
            ->assertOk()
            ->assertSee('20.000');

        // Pembayaran sebagian -> order masih di daftar kredit.
        $this->actingAs($user)->post(route('dashboard.order.settle.store', ['id' => $order->id]), [
            'payment_amount' => '5.000',
            'payment_method' => 'TUNAI',
        ])->assertRedirect(route('dashboard.order.credit'))->assertSessionHas('success');

        $this->assertSame(5000, $order->fresh()->payment);
        $this->assertSame('TUNAI', $order->fresh()->payment_method);
        $this->assertSame(5000, CashIn::where('order_id', $order->id)->sum('fund'));

        $this->actingAs($user)->get(route('dashboard.order.credit'))
            ->assertOk()
            ->assertSee($order->id_order);

        // Nominal melebihi sisa tagihan ditolak.
        $this->actingAs($user)->post(route('dashboard.order.settle.store', ['id' => $order->id]), [
            'payment_amount' => '16.000',
            'payment_method' => 'TUNAI',
        ])->assertSessionHas('failed');
        $this->assertSame(5000, $order->fresh()->payment);

        // Pelunasan sisa -> order pindah ke daftar selesai / tunai.
        $this->actingAs($user)->post(route('dashboard.order.settle.store', ['id' => $order->id]), [
            'payment_amount' => '15.000',
            'payment_method' => 'TUNAI',
        ])->assertRedirect(route('dashboard.order.credit'))->assertSessionHas('success');

        $this->assertSame(20000, $order->fresh()->payment);
        $this->assertSame(0, $order->fresh()->change);
        $this->assertSame(20000, CashIn::where('order_id', $order->id)->sum('fund'));

        $this->actingAs($user)->get(route('dashboard.order.credit'))
            ->assertOk()
            ->assertSee('Data Kosong')
            ->assertDontSee('Lunasi');
        $this->actingAs($user)->get(route('dashboard.order.list'))
            ->assertOk()
            ->assertSee($order->id_order);

        // Order yang sudah lunas tidak bisa dilunasi lagi.
        $this->actingAs($user)->get(route('dashboard.order.settle', ['id' => $order->id]))->assertNotFound();

        // Non-supplier tidak bisa mengakses pelunasan.
        $retailCompany = $this->createCompany('Retail Settle', Company::TYPE_RETAIL);
        $retailUser = $this->createUser($retailCompany);
        $this->actingAs($retailUser)->get(route('dashboard.order.settle', ['id' => $order->id]))->assertNotFound();
    }
}

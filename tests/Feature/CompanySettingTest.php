<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function createCompany(string $name = 'Apotek Test'): Company
    {
        return Company::create([
            'name' => $name,
            'type_subscription' => 'MONTHLY',
            'subscription_fee' => 100000,
            'expired_date' => now()->addMonth(),
            'grace_days_ended_at' => now()->addMonths(2),
        ]);
    }

    private function createUser(Company $company, bool $isOwner = true): User
    {
        return User::factory()->create([
            'company_id' => $company->id,
            'is_owner' => $isOwner,
            'is_management' => false,
        ]);
    }

    private function isPrintCheckboxChecked(string $html): bool
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $nodes = (new \DOMXPath($dom))->query('//input[@id="is_print"]');

        $this->assertNotFalse($nodes);
        $this->assertSame(1, $nodes->length);

        return $nodes->item(0)->hasAttribute('checked');
    }

    public function test_new_company_automatically_has_default_setting_is_auto_print_true(): void
    {
        $company = $this->createCompany();

        $this->assertNotNull($company->setting);
        $this->assertTrue($company->setting->is_auto_print);
        $this->assertTrue($company->isAutoPrintEnabled());
    }

    public function test_is_auto_print_falls_back_to_true_when_setting_row_is_missing(): void
    {
        $company = $this->createCompany();
        $company->setting()->delete();
        $company->unsetRelation('setting');

        $this->assertTrue($company->isAutoPrintEnabled());
    }

    public function test_owner_can_view_and_update_own_company_is_auto_print_setting(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');
        $ownerA = $this->createUser($companyA, true);

        $response = $this->actingAs($ownerA)->get(route('dashboard.company.setting'));
        $response->assertOk()->assertSee('Pengaturan Company');

        $response = $this->actingAs($ownerA)->put(route('dashboard.company.setting.update'), [
            'is_auto_print' => '0',
        ]);
        $response->assertRedirect(route('dashboard.company.setting'))->assertSessionHas('success');

        $this->assertFalse(Setting::where('company_id', $companyA->id)->firstOrFail()->is_auto_print);
        $this->assertTrue(Setting::where('company_id', $companyB->id)->firstOrFail()->is_auto_print);

        $response = $this->actingAs($ownerA)->put(route('dashboard.company.setting.update'), [
            'is_auto_print' => '1',
        ]);
        $response->assertRedirect(route('dashboard.company.setting'));

        $this->assertTrue(Setting::where('company_id', $companyA->id)->firstOrFail()->is_auto_print);
    }

    public function test_non_owner_cannot_access_or_update_company_setting_and_does_not_see_sidebar_menu(): void
    {
        $company = $this->createCompany();
        $cashier = $this->createUser($company, false);

        $this->actingAs($cashier)->get(route('dashboard.company.setting'))->assertForbidden();
        $this->actingAs($cashier)->put(route('dashboard.company.setting.update'), [
            'is_auto_print' => '0',
        ])->assertForbidden();

        $this->assertTrue(Setting::where('company_id', $company->id)->firstOrFail()->is_auto_print);

        $response = $this->actingAs($cashier)->get(route('dashboard.order.create'));
        $response->assertOk()->assertDontSee(route('dashboard.company.setting'), false);

        $owner = $this->createUser($company, true);
        $this->actingAs($owner)->get(route('dashboard.order.create'))
            ->assertOk()
            ->assertSee(route('dashboard.company.setting'), false);
    }

    public function test_order_confirmation_print_checkbox_follows_company_is_auto_print_setting(): void
    {
        $companyA = $this->createCompany('Company Auto True');
        $companyB = $this->createCompany('Company Auto False');
        $ownerA = $this->createUser($companyA, true);
        $ownerB = $this->createUser($companyB, true);

        // Default true -> auto check.
        $html = $this->actingAs($ownerA)->get(route('dashboard.order.create'))->assertOk()->getContent();
        $this->assertTrue($this->isPrintCheckboxChecked($html));

        // Set company A ke false -> tidak check.
        $this->actingAs($ownerA)->put(route('dashboard.company.setting.update'), ['is_auto_print' => '0']);
        $html = $this->actingAs($ownerA)->get(route('dashboard.order.create'))->assertOk()->getContent();
        $this->assertFalse($this->isPrintCheckboxChecked($html));

        // Company B tetap default true (tidak ikut berubah).
        $html = $this->actingAs($ownerB)->get(route('dashboard.order.create'))->assertOk()->getContent();
        $this->assertTrue($this->isPrintCheckboxChecked($html));
    }
}

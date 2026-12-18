<?php

namespace Tests\Feature;

use App\Actions\Inventory\RecordMaterialTransaction;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\CostSummaryReport;
use App\Filament\Pages\MaterialDashboard;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\MaterialResource;
use App\Filament\Resources\MaterialResource\Pages\CreateMaterial;
use App\Filament\Resources\MaterialTransactionResource;
use App\Filament\Resources\MaterialTransactionResource\Pages\CreateMaterialTransaction;
use App\Filament\Resources\RentalResource;
use App\Filament\Resources\SiteResource;
use App\Filament\Resources\SiteResource\Pages\ViewSite;
use App\Filament\Resources\SiteResource\RelationManagers\TransactionsRelationManager;
use App\Filament\Resources\UserResource;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Filament authorization tests.
 *
 * NOTE: The intl PHP extension is not installed in this environment.
 * Tests that would render Filament tables (which use the intl `format()` method
 * internally) are limited to HTTP responses for create/non-table pages, or use
 * static policy method assertions only. Listing pages are verified via policy
 * methods rather than HTTP GET to avoid the intl dependency.
 */
class FilamentAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_filament_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_admin_can_access_filament_dashboard(): void
    {
        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_store_keeper_can_manage_transactions_but_not_users(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();

        $this->actingAs($storeKeeper);

        $this->assertTrue(MaterialTransactionResource::canViewAny());
        $this->assertTrue(MaterialTransactionResource::canCreate());
        $this->assertFalse(UserResource::canViewAny());

        $this->get('/admin/users')
            ->assertForbidden();
    }

    public function test_site_engineer_can_create_transactions_but_not_manage_sites(): void
    {
        $engineer = User::where('email', 'epu.engineer@eecproducts.com')->firstOrFail();

        $this->actingAs($engineer);

        $this->assertTrue(MaterialTransactionResource::canViewAny());
        $this->assertTrue(MaterialTransactionResource::canCreate());
        $this->assertFalse(SiteResource::canCreate());

        $this->get('/admin/sites/create')
            ->assertForbidden();
    }

    public function test_finance_can_manage_invoices_but_not_materials(): void
    {
        $finance = User::where('email', 'finance@eecproducts.com')->firstOrFail();

        $this->actingAs($finance);

        $this->assertTrue(InvoiceResource::canViewAny());
        $this->assertTrue(InvoiceResource::canCreate());
        $this->assertFalse(MaterialResource::canCreate());

        $this->get('/admin/materials/create')
            ->assertForbidden();
    }

    public function test_store_keeper_can_view_rentals_but_not_create_them(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();

        $this->actingAs($storeKeeper);

        $this->assertTrue(RentalResource::canViewAny());
        $this->assertFalse(RentalResource::canCreate());

        $this->get('/admin/rentals/create')
            ->assertForbidden();
    }

    /** store_keeper row in permission matrix: Invoices = denied */
    public function test_store_keeper_cannot_access_invoices(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();

        $this->actingAs($storeKeeper);

        $this->assertFalse(InvoiceResource::canViewAny());
        $this->assertFalse(InvoiceResource::canCreate());

        // create route also forbidden (not a table render, safe without intl)
        $this->get('/admin/invoices/create')
            ->assertForbidden();
    }

    /** finance row in permission matrix: Invoices = Full CRUD */
    public function test_finance_has_full_invoice_crud_permissions(): void
    {
        $finance = User::where('email', 'finance@eecproducts.com')->firstOrFail();

        $this->actingAs($finance);

        $this->assertTrue(InvoiceResource::canViewAny());
        $this->assertTrue(InvoiceResource::canCreate());
        // canEdit / canDelete use a $record — pass a dummy non-null value
        $this->assertTrue(InvoiceResource::canEdit(new \stdClass));
        $this->assertFalse(InvoiceResource::canDelete(new \stdClass)); // only admin can delete
    }

    /** admin row in permission matrix: Users = Full CRUD */
    public function test_admin_can_manage_users(): void
    {
        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();

        $this->actingAs($admin);

        $this->assertTrue(UserResource::canViewAny());

        // /admin/users/create is a form page (no table render) — safe without intl
        $this->get('/admin/users/create')
            ->assertOk();
    }

    public function test_storekeeper_can_access_filament_dashboard(): void
    {
        $user = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();
        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_site_engineer_can_access_filament_dashboard(): void
    {
        $user = User::where('email', 'epu.engineer@eecproducts.com')->firstOrFail();
        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_finance_can_access_filament_dashboard(): void
    {
        $user = User::where('email', 'finance@eecproducts.com')->firstOrFail();
        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_site_engineer_sees_only_assigned_site(): void
    {
        $engineer = User::where('email', 'epu.engineer@eecproducts.com')->firstOrFail();
        $this->actingAs($engineer);

        $this->get('/admin/sites')
            ->assertOk();

        $sites = SiteResource::getEloquentQuery()->get();
        $this->assertCount(1, $sites);
        $this->assertSame($engineer->site_id, $sites->first()->id);
    }

    public function test_store_keeper_cannot_create_rentals(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();
        $this->actingAs($storeKeeper);

        $this->get('/admin/rentals')
            ->assertOk();

        $this->get('/admin/rentals/create')
            ->assertForbidden();
    }

    public function test_finance_cannot_create_material_transactions(): void
    {
        $finance = User::where('email', 'finance@eecproducts.com')->firstOrFail();
        $this->actingAs($finance);

        $this->get('/admin/material-transactions')
            ->assertOk();

        $this->get('/admin/material-transactions/create')
            ->assertForbidden();
    }

    public function test_store_keeper_can_access_create_material_transaction_page(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();
        $this->actingAs($storeKeeper);

        $this->get('/admin/material-transactions/create')
            ->assertOk();
    }

    public function test_transfer_with_to_site_creates_paired_records(): void
    {
        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $this->actingAs($admin);

        $centralStore = Site::where('is_central_store', true)->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();

        $recordAction = app(RecordMaterialTransaction::class);
        $tx = $recordAction->execute([
            'site_id' => $centralStore->id,
            'material_id' => $material->id,
            'direction' => 'transfer_out',
            'quantity' => 20,
            'to_site_id' => $epu->id,
            'ref_no' => 'WB-TEST-TO-SITE-01',
            'transaction_date' => now()->toDateString(),
            'notes' => 'Testing To field linkage',
            'created_by' => $admin->id,
            'status' => 'approved',
        ]);

        $this->assertNotNull($tx->to_site_id);
        $this->assertSame($epu->id, $tx->to_site_id);
        $this->assertNotNull($tx->linked_transaction_id);

        $paired = MaterialTransaction::find($tx->linked_transaction_id);
        $this->assertNotNull($paired);
        $this->assertSame('transfer_in', $paired->direction);
        $this->assertSame($epu->id, $paired->site_id);
        $this->assertSame($centralStore->id, $paired->from_site_id);
    }

    public function test_create_material_transaction_buttons_create_and_create_another(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $centralStore = Site::where('is_central_store', true)->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();

        // 1. "Create" button creates transaction + paired transfer_in and redirects
        Livewire::actingAs($admin)
            ->test(CreateMaterialTransaction::class)
            ->set('data.direction', 'transfer_out')
            ->set('data.site_id', $centralStore->id)
            ->set('data.to_site_id', $epu->id)
            ->set('data.material_id', $material->id)
            ->set('data.quantity', 15)
            ->set('data.transaction_date', now()->toDateString())
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirect(MaterialTransactionResource::getUrl('index'));

        $this->assertDatabaseHas('material_transactions', [
            'site_id' => $centralStore->id,
            'to_site_id' => $epu->id,
            'material_id' => $material->id,
            'direction' => 'transfer_out',
            'quantity' => 15,
        ]);

        // 2. "Create & create another" button creates transaction and resets form without redirect
        $component = Livewire::actingAs($admin)
            ->test(CreateMaterialTransaction::class)
            ->set('data.direction', 'transfer_out')
            ->set('data.site_id', $centralStore->id)
            ->set('data.to_site_id', $epu->id)
            ->set('data.material_id', $material->id)
            ->set('data.quantity', 12)
            ->set('data.transaction_date', now()->toDateString())
            ->call('createAnother')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertSame('transfer_out', $component->get('data.direction'));
        $this->assertEquals($centralStore->id, $component->get('data.site_id'));
        $this->assertEquals($epu->id, $component->get('data.to_site_id'));
        $this->assertNull($component->get('data.material_id'));
        $this->assertNull($component->get('data.quantity'));
        $this->assertDatabaseHas('material_transactions', [
            'site_id' => $centralStore->id,
            'to_site_id' => $epu->id,
            'material_id' => $material->id,
            'direction' => 'transfer_out',
            'quantity' => 12,
        ]);
    }

    public function test_create_material_transaction_maps_deficit_validation_error_to_form_field(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $centralStore = Site::where('is_central_store', true)->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();

        $component = Livewire::actingAs($admin)
            ->test(CreateMaterialTransaction::class)
            ->set('data.direction', 'transfer_out')
            ->set('data.site_id', $epu->id)
            ->set('data.to_site_id', $centralStore->id)
            ->set('data.material_id', $material->id)
            ->set('data.quantity', 999999)
            ->set('data.transaction_date', now()->toDateString())
            ->call('create')
            ->assertHasErrors(['data.quantity']);

        $this->assertStringContainsString('Available balance is', $component->html());
    }

    public function test_material_transactions_cannot_be_deleted(): void
    {
        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();
        $engineer = User::where('email', 'epu.engineer@eecproducts.com')->firstOrFail();
        $finance = User::where('email', 'finance@eecproducts.com')->firstOrFail();

        $tx = MaterialTransaction::firstOrFail();

        foreach ([$admin, $storeKeeper, $engineer, $finance] as $user) {
            $this->actingAs($user);
            $this->assertFalse(MaterialTransactionResource::canDelete($tx));
            $this->assertFalse(MaterialTransactionResource::canDeleteAny());
        }
    }

    public function test_clicking_site_shows_site_transaction_details(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();

        $this->actingAs($admin)
            ->get(SiteResource::getUrl('view', ['record' => $epu]))
            ->assertOk();

        $component = Livewire::actingAs($admin)
            ->test(TransactionsRelationManager::class, [
                'ownerRecord' => $epu,
                'pageClass' => ViewSite::class,
            ]);

        $component->assertOk();
        $this->assertStringContainsString('WB-EPU-0101', $component->html());
    }

    public function test_admin_and_store_keeper_can_create_material(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(CreateMaterial::class)
            ->set('data.item_code', 'SCAF-TEST-99')
            ->set('data.name', 'Test Scaffolding Tube 99')
            ->set('data.category', 'Scaffolding')
            ->set('data.unit_of_measure', 'Pcs')
            ->set('data.market_rate_per_day', 5.0)
            ->set('data.eeig_discount_percent', 25.0)
            ->set('data.depreciation_rate_per_day', 0.5)
            ->set('data.replacement_cost', 500.0)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'item_code' => 'SCAF-TEST-99',
            'name' => 'Test Scaffolding Tube 99',
            'category' => 'Scaffolding',
        ]);
    }

    public function test_company_balance_sheet_site_badges_link_to_site_detail(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $centralStore = Site::where('is_central_store', true)->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get('/admin/company-balance-sheet')
            ->assertOk();

        $response->assertSee(SiteResource::getUrl('view', ['record' => $centralStore]), false);
        $response->assertSee(SiteResource::getUrl('view', ['record' => $epu]), false);
    }

    public function test_add_material_to_site_prefills_site_and_in_direction(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();

        $this->actingAs($admin)
            ->get(SiteResource::getUrl('view', ['record' => $epu]))
            ->assertOk()
            ->assertSee('Add Material');

        Livewire::actingAs($admin)
            ->withQueryParams([
                'site_id' => $epu->id,
                'direction' => 'in',
            ])
            ->test(CreateMaterialTransaction::class)
            ->assertSet('data.site_id', $epu->id)
            ->assertSet('data.direction', 'in')
            ->set('data.material_id', $material->id)
            ->set('data.quantity', 25)
            ->set('data.transaction_date', now()->toDateString())
            ->set('data.supplier_name', 'Addis Steel Supply')
            ->set('data.supplier_contact', '+251911223344')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('material_transactions', [
            'site_id' => $epu->id,
            'material_id' => $material->id,
            'direction' => 'in',
            'quantity' => 25,
            'supplier_name' => 'Addis Steel Supply',
            'supplier_contact' => '+251911223344',
        ]);
    }

    public function test_cost_summary_compute_monthly_rentals_action_populates_period(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $period = now()->format('Y-m');

        $component = Livewire::actingAs($admin)
            ->test(CostSummaryReport::class)
            ->set('period', $period)
            ->callAction('compute_rentals')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rentals', [
            'billing_period' => $period,
        ]);

        $this->assertStringContainsString('EPU', $component->html());
        $this->assertStringContainsString('Monthly Depr. (ETB)', $component->html());
        $this->assertStringContainsString('OVERALL COMPANY SCAFFOLDING TOTAL', $component->html());
    }

    public function test_cost_summary_edit_material_rates_updates_depreciation_and_recomputes(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();
        $period = now()->format('Y-m');

        Livewire::actingAs($admin)
            ->test(CostSummaryReport::class)
            ->set('period', $period)
            ->callAction('edit_material_rates', data: [
                'material_id' => $material->id,
                'replacement_cost' => 585.00,
                'useful_life_years' => 4,
                'market_rate_per_day' => 4.00,
                'eeig_discount_percent' => 25.00,
                'depreciation_rate_per_day' => 0.38,
                'recompute_period' => true,
            ])
            ->assertHasNoErrors();

        $material->refresh();
        $this->assertSame(585.0, (float) $material->replacement_cost);
        $this->assertSame(4, (int) $material->useful_life_years);
        $this->assertSame(12.1875, (float) $material->asset_monthly_depreciation);
        $this->assertSame(0.4063, (float) $material->asset_daily_depreciation);
        $this->assertSame(0.38, (float) $material->depreciation_rate_per_day);
        $this->assertSame(2.62, (float) $material->effective_daily_rate);
    }

    public function test_fixed_asset_cost_summary_calculates_4_year_depreciation_and_site_breakdown(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();
        $material->update([
            'replacement_cost' => 585.00,
            'useful_life_years' => 4,
        ]);

        // EPU has 500 units of SCAF-CL-01 and 250 units of SCAF-HF-SET from seeder
        $period = now()->format('Y-m');
        $component = Livewire::actingAs($admin)
            ->test(CostSummaryReport::class)
            ->set('period', $period)
            ->call('selectSite', $epu->id)
            ->assertHasNoErrors();

        $html = $component->html();
        // 500 * 585 = 292,500.00 asset value for SCAF-CL-01; / 48 = 6,093.75 monthly cost
        $this->assertStringContainsString('Itemized Material Cost Breakdown', $html);
        $this->assertStringContainsString('292,500.00', $html);
        $this->assertStringContainsString('6,093.75', $html);
        $this->assertStringContainsString('6-Month Overall Scaffolding Cost Total', $html);
    }

    public function test_rentals_and_leases_hidden_from_admin_navigation_and_material_dashboard_volume_is_exact(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertFalse(RentalResource::shouldRegisterNavigation());

        $admin = User::where('email', 'admin@eecproducts.com')->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();
        $central = Site::where('is_central_store', true)->firstOrFail();
        $epu = Site::where('code', 'EPU')->firstOrFail();

        // Seeder puts 2,000 SCAF-CL-01 in Central Store and transfers 500 to EPU (net company stock = 2,000)
        // Record 100 damaged at EPU -> net company stock must become 1,900 (not 2,000 + 500 + 500 + 100 = 3,100)
        app(RecordMaterialTransaction::class)->execute([
            'site_id' => $epu->id,
            'material_id' => $material->id,
            'direction' => 'damaged',
            'quantity' => 100,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
            'status' => 'approved',
        ]);

        // Pending transaction should not affect approved stock volume
        app(RecordMaterialTransaction::class)->execute([
            'site_id' => $central->id,
            'material_id' => $material->id,
            'direction' => 'in',
            'quantity' => 777,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
            'status' => 'pending_approval',
        ]);

        $component = Livewire::actingAs($admin)->test(MaterialDashboard::class);
        $txVolumes = $component->viewData('txVolumes');

        $this->assertSame(1900.0, (float) $txVolumes[$material->id]);
    }

    public function test_branded_admin_login_page_renders_and_authenticates(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Sign in to EEIG Admin')
            ->assertSee('EEIG / EEC Enterprise Portal')
            ->assertSee('Open Viewer Dashboard');

        Livewire::test(Login::class)
            ->set('data.email', 'admin@eecproducts.com')
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticated();
    }
}

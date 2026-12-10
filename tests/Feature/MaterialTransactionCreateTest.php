<?php

namespace Tests\Feature;

use App\Filament\Resources\MaterialTransactionResource\Pages\CreateMaterialTransaction;
use App\Models\Material;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialTransactionCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_store_keeper_can_create_in_transaction_from_filament_form(): void
    {
        $storeKeeper = User::where('email', 'storekeeper@eecproducts.com')->firstOrFail();
        $this->actingAs($storeKeeper);

        $site = Site::where('is_central_store', true)->firstOrFail();
        $material = Material::where('item_code', 'SCAF-CL-01')->firstOrFail();

        Livewire::test(CreateMaterialTransaction::class)
            ->set('data.direction', 'in')
            ->set('data.site_id', $site->id)
            ->set('data.material_id', $material->id)
            ->set('data.quantity', 10)
            ->set('data.transaction_date', now()->toDateString())
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Material transaction recorded successfully.')
            ->assertRedirect(route('filament.admin.resources.material-transactions.index'));

        $this->assertDatabaseHas('material_transactions', [
            'direction' => 'in',
            'quantity' => 10,
            'material_id' => $material->id,
            'site_id' => $site->id,
            'status' => 'approved',
            'created_by' => $storeKeeper->id,
            'approved_by' => $storeKeeper->id,
        ]);
    }
}

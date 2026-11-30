<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterProdukBisnisKasirTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_can_access_all_master_produk_and_master_bisnis_pelanggan_routes(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apotek Hutama Test',
            'slug' => 'apotek-hutama-test',
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        $kasirRole = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'is_system' => true,
        ]);

        $kasir = User::create([
            'tenant_id' => $tenant->id,
            'current_branch_id' => $branch->id,
            'name' => 'Kasir Grabag',
            'email' => 'kasir-master@apotekhutama.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        $kasir->roles()->attach($kasirRole->id);
        $kasir->branches()->attach($branch->id, ['is_default' => true]);

        $unit = ProductUnit::create(['tenant_id' => $tenant->id, 'code' => 'STRIP', 'name' => 'Strip']);
        $cat = ProductCategory::create(['tenant_id' => $tenant->id, 'code' => 'KAT-01', 'name' => 'Obat Bebas']);
        $product = Product::create([
            'tenant_id' => $tenant->id,
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-001',
            'name' => 'Paracetamol 500mg',
            'buy_price' => 2000,
            'sell_price' => 3000,
            'margin_percentage' => 50,
            'min_stock' => 10,
            'max_stock' => 100,
            'drug_class' => 'obat_bebas',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'code' => 'CST-001',
            'name' => 'Budi Santoso',
            'member_level' => 'reguler',
            'loyalty_points' => 20,
            'is_active' => true,
        ]);

        $routes = [
            'products.index',
            'products.min_max',
            'products.import',
            'products.pricing',
            'inventory.adjustments',
            'inventory.opname',
            'products.hpp_correction',
            'products.hpp_history',
            'products.consignment',
            'products.units',
            'products.margin_categories',
            'products.categories',
            'products.classes',
            'customers.index',
            'customers.points',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($kasir)->get(route($routeName))->assertStatus(200);
        }

        // Test Koreksi HPP & Poin Pelanggan actions as Kasir
        $this->actingAs($kasir)->post(route('products.hpp_correction.store'), [
            'product_id' => $product->id,
            'new_hpp' => 2200,
            'reason' => 'Harga faktur baru',
        ])->assertRedirect(route('products.hpp_history'));

        $this->assertEquals(2200, (float) $product->fresh()->buy_price);
        $this->assertDatabaseHas('hpp_corrections', ['product_id' => $product->id, 'new_hpp' => 2200]);

        $this->actingAs($kasir)->post(route('customers.points.adjust', $customer), [
            'action_type' => 'add',
            'points' => 15,
            'member_level' => 'silver',
        ])->assertRedirect();

        $this->assertSame(35, $customer->fresh()->loyalty_points);
        $this->assertSame('silver', $customer->fresh()->member_level);
    }
}

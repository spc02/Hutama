<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Product\Models\MarginCategory;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductClass;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Sales\Models\Sale;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarginClassAndPrescriptionSaleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $tenant;

    private Branch $branch;

    private ProductUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Test',
            'slug' => 'apotek-test',
            'email' => 'owner@test.id',
            'status' => 'active',
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-TST',
            'name' => 'Cabang Test',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Owner Test',
            'email' => 'owner@test.id',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->unit = ProductUnit::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'TAB',
            'name' => 'Tablet',
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);
    }

    public function test_margin_category_and_product_class_crud_and_product_linking(): void
    {
        $this->actingAs($this->owner)
            ->post(route('products.margin_categories.store'), [
                'name' => 'Obat Bebas Margin',
                'markup_main' => 25,
                'markup_prescription' => 30,
                'markup_wholesale' => 15,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $mc = MarginCategory::withoutGlobalScopes()->first();
        $this->assertNotNull($mc);
        $this->assertSame('Obat Bebas Margin', $mc->name);

        $this->actingAs($this->owner)
            ->post(route('products.classes.store'), [
                'name' => 'Obat Paten',
                'code' => 'PTN',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $pc = ProductClass::withoutGlobalScopes()->first();
        $this->assertNotNull($pc);
        $this->assertSame('PTN', $pc->code);

        $this->actingAs($this->owner)
            ->post(route('products.store'), [
                'code' => 'OBT-MC-1',
                'name' => 'Paracetamol Test',
                'product_category_id' => null,
                'margin_category_id' => $mc->id,
                'product_class_id' => $pc->id,
                'base_unit_id' => $this->unit->id,
                'buy_price' => 1000,
                'sell_price' => 1250,
                'min_stock' => 5,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::withoutGlobalScopes()->where('code', 'OBT-MC-1')->first();
        $this->assertSame($mc->id, $product->margin_category_id);
        $this->assertSame($pc->id, $product->product_class_id);

        $this->actingAs($this->owner)->get(route('products.margin_categories'))->assertOk()->assertSee('Obat Bebas Margin');
        $this->actingAs($this->owner)->get(route('products.classes'))->assertOk()->assertSee('Obat Paten');
    }

    public function test_prescription_simpan_dan_tebus_creates_prescription_and_sale(): void
    {
        $doctor = Doctor::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'dr. Andi',
            'is_active' => true,
        ]);

        $pharmacist = Pharmacist::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Apt. Sinta',
            'sipa_number' => 'SIPA-001',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Budi Santoso',
            'member_level' => 'Umum',
            'is_active' => true,
        ]);

        $product = Product::create([
            'tenant_id' => $this->tenant->id,
            'base_unit_id' => $this->unit->id,
            'code' => 'RX-PROD-1',
            'name' => 'Amoxicillin 500mg',
            'buy_price' => 1000,
            'sell_price' => 2000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        ProductBatch::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $product->id,
            'batch_number' => 'B-RX-01',
            'expired_date' => now()->addYear()->toDateString(),
            'buy_price' => 1000,
            'initial_stock' => 50,
            'current_stock' => 50,
            'status' => 'active',
        ]);

        $res = $this->actingAs($this->owner)->post(route('prescriptions.store'), [
            'action_mode' => 'dispense',
            'customer_id' => $customer->id,
            'patient_name' => $customer->name,
            'doctor_id' => $doctor->id,
            'pharmacist_id' => $pharmacist->id,
            'prescription_date' => now()->format('Y-m-d\TH:i'),
            'staff_name' => 'Alya',
            'warehouse_location' => 'Pelayanan',
            'sales_channel' => 'Offline',
            'r_groups' => [
                ['r_number' => 'R/1', 'pharmacy_fee' => 2000, 'notes' => 'Racik'],
            ],
            'items' => [
                [
                    'r_number' => 'R/1',
                    'product_id' => $product->id,
                    'quantity_prescribed' => 5,
                    'unit_price' => 2000,
                    'dosage_instructions' => '3x1 sesudah makan',
                ],
            ],
            'payment_method' => 'cash',
            'discount_type' => 'none',
            'discount_value' => 0,
            'amount_paid' => 15000,
        ]);

        $res->assertRedirect(route('prescriptions.index'));

        $rx = Prescription::withoutGlobalScopes()->first();
        $this->assertNotNull($rx);
        $this->assertSame('completed', $rx->status);
        $this->assertSame($pharmacist->id, $rx->pharmacist_id);

        $sale = Sale::withoutGlobalScopes()->where('prescription_id', $rx->id)->first();
        $this->assertNotNull($sale);
        $this->assertSame('prescription', $sale->sale_type);
        $this->assertSame('Alya', $sale->staff_name);
    }
}

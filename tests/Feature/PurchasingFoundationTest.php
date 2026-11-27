<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Supplier;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductCategory;
use App\Modules\Product\Models\ProductUnit;
use App\Modules\Product\Models\ProductUnitConversion;
use App\Modules\Purchasing\Models\PurchaseDefecta;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PurchasingFoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Tenant $tenant;
    private Branch $branch;
    private Supplier $supplierA;
    private Supplier $supplierB;
    private Product $product1;
    private Product $product2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama',
            'slug' => 'apotek-hutama',
            'company_name' => 'PT Hutama Medika Farma',
            'email' => 'admin@apotekhutama.test',
            'status' => 'active',
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Super Admin',
            'email' => 'super@apotek.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $cat = ProductCategory::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'KAT-01',
            'name' => 'Analgesik',
        ]);

        $unit = ProductUnit::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'Strip',
            'name' => 'Strip',
        ]);

        $this->supplierA = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-A',
            'name' => 'PT Kimia Farma',
            'is_active' => true,
        ]);

        $this->supplierB = Supplier::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SUP-B',
            'name' => 'PT Enseval',
            'is_active' => true,
        ]);

        $this->product1 = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-001',
            'name' => 'Paracetamol 500mg',
            'buy_price' => 2000,
            'sell_price' => 3500,
            'min_stock' => 20,
            'max_stock' => 100,
            'is_active' => true,
        ]);

        $this->product2 = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'product_category_id' => $cat->id,
            'base_unit_id' => $unit->id,
            'code' => 'OBT-002',
            'name' => 'Amoxicillin 500mg',
            'buy_price' => 5000,
            'sell_price' => 8000,
            'min_stock' => 15,
            'max_stock' => 80,
            'is_active' => true,
        ]);
    }

    public function test_pending_defecta_merges_duplicate_product_instead_of_creating_duplicates(): void
    {
        $this->actingAs($this->user);

        $this->post(route('purchasing.defecta.store'), [
            'items' => [
                ['product_id' => $this->product1->id, 'requested_qty' => 10, 'preferred_supplier_id' => $this->supplierA->id],
            ],
        ])->assertRedirect(route('purchasing.defecta'));

        $this->post(route('purchasing.defecta.store'), [
            'items' => [
                ['product_id' => $this->product1->id, 'requested_qty' => 15, 'preferred_supplier_id' => $this->supplierA->id],
            ],
        ])->assertRedirect(route('purchasing.defecta'));

        $this->assertEquals(1, PurchaseDefecta::where('product_id', $this->product1->id)->where('status', 'pending')->count());
        $this->assertEquals(25.0, (float) PurchaseDefecta::where('product_id', $this->product1->id)->first()->requested_qty);
    }

    public function test_defecta_to_order_auto_splits_po_by_supplier_and_prevents_double_conversion(): void
    {
        $this->actingAs($this->user);

        $d1 = PurchaseDefecta::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product1->id,
            'suggested_qty' => 20,
            'requested_qty' => 20,
            'preferred_supplier_id' => $this->supplierA->id,
            'status' => 'pending',
            'user_id' => $this->user->id,
        ]);

        $d2 = PurchaseDefecta::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product2->id,
            'suggested_qty' => 10,
            'requested_qty' => 10,
            'preferred_supplier_id' => $this->supplierB->id,
            'status' => 'pending',
            'user_id' => $this->user->id,
        ]);

        $payload = [
            'defecta_ids' => [$d1->id, $d2->id],
            'order_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $this->product1->id, 'supplier_id' => $this->supplierA->id, 'quantity' => 20, 'buy_price' => 2000],
                ['product_id' => $this->product2->id, 'supplier_id' => $this->supplierB->id, 'quantity' => 10, 'buy_price' => 5000],
            ],
        ];

        $this->post(route('purchasing.defecta.to_order'), $payload)
            ->assertRedirect(route('purchasing.orders'));

        $this->assertEquals(2, PurchaseOrder::count());
        $this->assertEquals('ordered', $d1->fresh()->status);
        $this->assertEquals('ordered', $d2->fresh()->status);

        // Second submission of the same defecta_ids must be rejected
        $this->post(route('purchasing.defecta.to_order'), $payload)
            ->assertRedirect(route('purchasing.defecta'))
            ->assertSessionHas('error');

        $this->assertEquals(2, PurchaseOrder::count());
    }

    public function test_invoice_prevents_duplicate_supplier_invoice_number_and_tracks_partial_po_receipt(): void
    {
        $this->actingAs($this->user);

        $po = PurchaseOrder::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $this->supplierA->id,
            'po_number' => 'PO-TEST-001',
            'order_date' => now()->toDateString(),
            'subtotal' => 20000,
            'grand_total' => 20000,
            'status' => 'sent',
            'user_id' => $this->user->id,
        ]);

        $poItem = $po->items()->create([
            'product_id' => $this->product1->id,
            'unit_id' => $this->product1->base_unit_id,
            'quantity_ordered' => 10,
            'quantity_received' => 0,
            'buy_price' => 2000,
            'subtotal' => 20000,
        ]);

        // 1. Partial receipt (6 of 10)
        $this->post(route('purchasing.invoices.store'), [
            'supplier_id' => $this->supplierA->id,
            'supplier_invoice_number' => 'FKT-KF-001',
            'purchase_order_id' => $po->id,
            'invoice_date' => now()->toDateString(),
            'receiving_location' => 'Pelayanan',
            'payment_type' => 'kredit',
            'payment_term_days' => 7,
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product1->id,
                    'batch_number' => 'B-001',
                    'expired_date' => now()->addYear()->toDateString(),
                    'quantity' => 6,
                    'buy_price' => 2000,
                ],
            ],
        ])->assertRedirect(route('purchasing.invoices'));

        $this->assertEquals('received_partial', $po->fresh()->status);
        $this->assertEquals(6.0, (float) $poItem->fresh()->quantity_received);

        // 2. Duplicate supplier_invoice_number must be rejected
        $this->post(route('purchasing.invoices.store'), [
            'supplier_id' => $this->supplierA->id,
            'supplier_invoice_number' => 'FKT-KF-001',
            'purchase_order_id' => $po->id,
            'invoice_date' => now()->toDateString(),
            'receiving_location' => 'Pelayanan',
            'payment_type' => 'kredit',
            'payment_term_days' => 7,
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product1->id,
                    'batch_number' => 'B-002',
                    'expired_date' => now()->addYear()->toDateString(),
                    'quantity' => 4,
                    'buy_price' => 2000,
                ],
            ],
        ])->assertSessionHas('error');

        $this->assertEquals(1, PurchaseInvoice::count());

        // 3. Remaining 4 with new invoice number completes PO
        $this->post(route('purchasing.invoices.store'), [
            'supplier_id' => $this->supplierA->id,
            'supplier_invoice_number' => 'FKT-KF-002',
            'purchase_order_id' => $po->id,
            'invoice_date' => now()->toDateString(),
            'receiving_location' => 'Pelayanan',
            'payment_type' => 'kredit',
            'payment_term_days' => 7,
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product1->id,
                    'batch_number' => 'B-002',
                    'expired_date' => now()->addYear()->toDateString(),
                    'quantity' => 4,
                    'buy_price' => 2000,
                ],
            ],
        ])->assertRedirect(route('purchasing.invoices'));

        $this->assertEquals('received_full', $po->fresh()->status);
        $this->assertEquals(10.0, (float) $poItem->fresh()->quantity_received);
    }

    public function test_auto_generate_defecta_works_without_errors(): void
    {
        $this->actingAs($this->user);

        $this->post(route('purchasing.defecta.auto_generate'))
            ->assertRedirect(route('purchasing.defecta'))
            ->assertSessionHas('success');

        $this->assertEquals(2, PurchaseDefecta::where('status', 'pending')->count());
    }

    public function test_groq_ai_invoice_parser_extracts_header_and_items(): void
    {
        $this->actingAs($this->user);

        config(['services.groq.api_key' => 'gsk_test_dummy_key']);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'supplier_name' => 'PT Kimia Farma',
                                'sales_name' => 'Bpk. Hendra',
                                'supplier_invoice_number' => 'KF-AI-9901',
                                'invoice_date' => '2026-11-27',
                                'payment_type' => 'kredit',
                                'payment_term_days' => 14,
                                'discount_percent' => 5,
                                'default_ppn_percent' => 11,
                                'cashback_amount' => 0,
                                'other_cost_amount' => 0,
                                'items' => [
                                    [
                                        'product_query' => 'Paracetamol 500mg',
                                        'batch_number' => 'BTH-AI-01',
                                        'expired_date' => '2028-10-15',
                                        'quantity' => 25,
                                        'buy_price' => 2100,
                                        'discount_percentage' => 2,
                                        'tax_percentage' => 11,
                                        'notes' => 'Dari Groq AI',
                                    ],
                                ],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson(route('purchasing.invoices.parse_text'), [
            'faktur_text' => 'Faktur PT Kimia Farma No KF-AI-9901 Paracetamol 500mg 25 strip @2100',
            'use_ai' => true,
            'default_ppn_percent' => 11,
        ]);

        $response->assertOk()
            ->assertJsonPath('parser_mode', 'groq_text')
            ->assertJsonPath('header.supplier_id', (string) $this->supplierA->id)
            ->assertJsonPath('header.supplier_invoice_number', 'KF-AI-9901')
            ->assertJsonPath('header.payment_term_days', 14)
            ->assertJsonPath('items.0.product_id', (string) $this->product1->id)
            ->assertJsonPath('items.0.batch_number', 'BTH-AI-01')
            ->assertJsonPath('items.0.quantity', 25);
    }

    public function test_multi_ai_pool_fails_over_from_rate_limited_groq_to_gemini(): void
    {
        $this->actingAs($this->user);

        config([
            'services.groq.api_key' => "gsk_limit_1\ngsk_limit_2",
            'services.gemini.api_key' => 'AIza_fallback_key',
        ]);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'supplier_name' => 'PT Enseval',
                                        'supplier_invoice_number' => 'ENS-FAILOVER-01',
                                        'invoice_date' => '2026-11-27',
                                        'payment_type' => 'kredit',
                                        'payment_term_days' => 30,
                                        'items' => [
                                            [
                                                'product_query' => 'Amoxicillin 500mg',
                                                'batch_number' => 'AMX-99',
                                                'expired_date' => '2028-12-01',
                                                'quantity' => 10,
                                                'buy_price' => 5000,
                                            ],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson(route('purchasing.invoices.parse_text'), [
            'faktur_text' => 'Faktur PT Enseval Amoxicillin 500mg 10 strip',
            'use_ai' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('parser_mode', 'gemini_text')
            ->assertJsonPath('header.supplier_id', (string) $this->supplierB->id)
            ->assertJsonPath('items.0.product_id', (string) $this->product2->id)
            ->assertJsonPath('items.0.batch_number', 'AMX-99');
    }

    public function test_invoice_box_unit_converts_to_base_unit_stock_and_saves_conversion(): void
    {
        $this->actingAs($this->user);

        $boxUnit = ProductUnit::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'Box',
            'name' => 'Box',
        ]);

        $this->post(route('purchasing.invoices.store'), [
            'supplier_id' => $this->supplierA->id,
            'supplier_invoice_number' => 'FKT-BOX-001',
            'invoice_date' => now()->toDateString(),
            'receiving_location' => 'Pelayanan',
            'payment_type' => 'kredit',
            'payment_term_days' => 7,
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product1->id,
                    'unit_id' => $boxUnit->id,
                    'conversion_factor' => 10,
                    'batch_number' => 'BOX-10',
                    'expired_date' => now()->addYear()->toDateString(),
                    'quantity' => 3,
                    'buy_price' => 10700,
                ],
            ],
        ])->assertRedirect(route('purchasing.invoices'));

        $this->assertEquals(30.0, (float) $this->product1->fresh()->total_stock);
        $this->assertDatabaseHas('product_unit_conversions', [
            'product_id' => $this->product1->id,
            'from_unit_id' => $boxUnit->id,
            'to_unit_id' => $this->product1->base_unit_id,
            'conversion_factor' => 10,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_a_cannot_see_tenant_b_data(): void
    {
        // 1. Create two separate tenants
        $tenantA = Tenant::create([
            'name' => 'Apotek Sehat A',
            'slug' => 'apotek-sehat-a',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Apotek Farma B',
            'slug' => 'apotek-farma-b',
        ]);

        // 2. Create customer for Tenant B
        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Pasien Rahasia Tenant B',
            'phone' => '08999999999',
        ]);

        // 3. Create customer for Tenant A
        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenantA->id,
            'name' => 'Pasien Sahabat Tenant A',
            'phone' => '08111111111',
        ]);

        // 4. Authenticate as User from Tenant A
        $userA = User::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Karyawan Tenant A',
            'email' => 'staff.a@test.com',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($userA);

        // 5. Query customers through standard Eloquent
        $customersVisibleToA = Customer::all();

        // 6. Assertions
        $this->assertCount(1, $customersVisibleToA);
        $this->assertEquals('Pasien Sahabat Tenant A', $customersVisibleToA->first()->name);
        $this->assertFalse($customersVisibleToA->contains('name', 'Pasien Rahasia Tenant B'));
    }

    public function test_creating_model_automatically_attaches_tenant_id(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Apotek Sentosa',
            'slug' => 'apotek-sentosa',
        ]);

        $userA = User::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Admin Sentosa',
            'email' => 'admin.sentosa@test.com',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($userA);

        $customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '085712345678',
        ]);

        $this->assertEquals($tenantA->id, $customer->tenant_id);
    }
}

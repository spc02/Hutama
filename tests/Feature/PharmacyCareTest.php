<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Business\Models\Branch;
use App\Modules\Sales\Models\PharmacyCareRecord;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyCareTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = Tenant::create([
            'name' => 'Apotek Care Test',
            'slug' => 'apotek-care-test',
            'email' => 'care@test.id',
            'status' => 'active',
        ]);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CBG-PC',
            'name' => 'Cabang Care',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Apt. Care',
            'email' => 'care@test.id',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
            'status' => 'active',
        ]);
    }

    public function test_can_create_filter_update_and_delete_pharmacy_care_records(): void
    {
        $this->actingAs($this->owner)
            ->post(route('sales.pharmacy_care.store'), [
                'service_at' => now()->format('Y-m-d\TH:i'),
                'service_type' => 'home_care',
                'patient_name' => 'Bpk. Ahmad',
                'patient_age' => 52,
                'patient_gender' => 'L',
                'patient_phone' => '081234567890',
                'complaint' => 'Cek kepatuhan minum obat hipertensi di rumah',
                'pharmacist_assessment' => 'Pasien sering lupa minum dosis pagi',
                'action_taken' => 'Edukasi minum Amlodipine pagi hari rutin',
                'medicine_info' => 'Amlodipine 5mg',
                'follow_up_date' => now()->addDays(7)->toDateString(),
                'staff_name' => 'Apt. Care',
            ])
            ->assertRedirect();

        $record = PharmacyCareRecord::withoutGlobalScopes()->first();
        $this->assertNotNull($record);
        $this->assertSame('home_care', $record->service_type);
        $this->assertSame(52, $record->patient_age);
        $this->assertSame('L', $record->patient_gender);
        $this->assertSame('081234567890', $record->patient_phone);

        $this->actingAs($this->owner)
            ->get(route('sales.pharmacy_care', ['type' => 'home_care']))
            ->assertOk()
            ->assertSee('Bpk. Ahmad')
            ->assertSee('Amlodipine 5mg');

        $this->actingAs($this->owner)
            ->put(route('sales.pharmacy_care.update', $record), [
                'service_date' => now()->toDateString(),
                'service_type' => 'konseling',
                'patient_name' => 'Bpk. Ahmad',
                'complaint' => 'Konseling lanjutan dosis obat',
                'action_taken' => 'Jadwal minum disesuaikan',
                'medicine_info' => 'Amlodipine 10mg',
                'staff_name' => 'Apt. Care',
            ])
            ->assertRedirect();

        $this->assertSame('konseling', $record->fresh()->service_type);

        $this->actingAs($this->owner)
            ->delete(route('sales.pharmacy_care.destroy', $record))
            ->assertRedirect();

        $this->assertSame(0, PharmacyCareRecord::withoutGlobalScopes()->count());
    }
}

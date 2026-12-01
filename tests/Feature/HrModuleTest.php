<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\HR\Models\Employee;
use App\Modules\HR\Models\HrAttendance;
use App\Modules\HR\Models\HrLeave;
use App\Modules\HR\Models\HrPayroll;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\User\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Branch $branch;

    private User $owner;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Apotek Hutama HR Test',
            'slug' => 'apotek-hutama-hr',
            'is_active' => true,
        ]);

        AccountingService::seedDefaultChartOfAccounts($this->tenant->id);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'CBG-GBG',
            'name' => 'Apotek Hutama Grabag',
            'is_main' => true,
            'is_active' => true,
        ]);

        $ownerRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tenant Owner',
            'slug' => 'tenant-owner',
            'is_system' => true,
        ]);

        $kasirRole = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Kasir',
            'slug' => 'kasir',
            'is_system' => true,
        ]);

        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Owner Hutama',
            'email' => 'owner-hr@apotekhutama.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        $this->owner->roles()->attach($ownerRole->id);
        $this->owner->branches()->attach($this->branch->id, ['is_default' => true]);

        $this->kasir = User::create([
            'tenant_id' => $this->tenant->id,
            'current_branch_id' => $this->branch->id,
            'name' => 'Kasir Grabag',
            'email' => 'kasir-hr@apotekhutama.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        $this->kasir->roles()->attach($kasirRole->id);
        $this->kasir->branches()->attach($this->branch->id, ['is_default' => true]);
    }

    public function test_owner_can_manage_employees_and_payroll(): void
    {
        $this->actingAs($this->owner)
            ->post(route('hr.employees.store'), [
                'branch_id' => $this->branch->id,
                'name' => 'Salsa',
                'position' => 'Kasir',
                'phone' => '08123456789',
                'default_shift' => 'Shift Pagi (07:00 - 14:00)',
                'base_salary' => 1800000,
                'allowance' => 300000,
            ])
            ->assertRedirect();

        $employee = Employee::where('name', 'Salsa')->firstOrFail();
        $this->assertEquals(1800000, (float) $employee->base_salary);

        $period = now()->format('Y-m');
        $this->actingAs($this->owner)
            ->post(route('hr.payroll.generate'), [
                'period_month' => $period,
                'branch_id' => 'all',
            ])
            ->assertRedirect();

        $payroll = HrPayroll::where('employee_id', $employee->id)->where('period_month', $period)->firstOrFail();
        $this->assertEquals(2100000, (float) $payroll->net_salary);

        $this->actingAs($this->owner)
            ->post(route('hr.payroll.update', $payroll), [
                'bonus_overtime' => 250000,
                'deduction_kasbon' => 100000,
            ])
            ->assertRedirect();

        $payroll->refresh();
        $this->assertEquals(2250000, (float) $payroll->net_salary);

        $this->actingAs($this->owner)
            ->post(route('hr.payroll.paid', $payroll))
            ->assertRedirect();

        $payroll->refresh();
        $this->assertSame('paid', $payroll->status);
    }

    public function test_kasir_can_clock_in_out_and_request_leave_but_cannot_access_payroll(): void
    {
        $employee = Employee::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'employee_code' => 'KRY-001',
            'name' => 'Alsa',
            'position' => 'Kasir',
            'default_shift' => 'Shift Siang (14:00 - 21:00)',
            'base_salary' => 1800000,
            'allowance' => 300000,
            'is_active' => true,
        ]);

        // Kasir can view Absensi & clock in/out
        $this->actingAs($this->kasir)->get(route('hr.attendances'))->assertStatus(200);
        $this->actingAs($this->kasir)->post(route('hr.attendances.clock_in'), [
            'employee_id' => $employee->id,
            'shift_name' => 'Shift Siang (14:00 - 21:00)',
        ])->assertRedirect();

        $attendance = HrAttendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertNotNull($attendance->clock_in);

        $this->actingAs($this->kasir)->post(route('hr.attendances.clock_out', $attendance))->assertRedirect();
        $this->assertNotNull($attendance->fresh()->clock_out);

        // Kasir can submit Leave
        $this->actingAs($this->kasir)->post(route('hr.leaves.store'), [
            'employee_id' => $employee->id,
            'leave_type' => 'cuti',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'reason' => 'Acara keluarga',
        ])->assertRedirect();

        $leave = HrLeave::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(2, $leave->total_days);
        $this->assertSame('pending', $leave->status);

        // Kasir cannot access Payroll or approve Leave
        $this->actingAs($this->kasir)->get(route('hr.payroll'))->assertRedirect();
        $this->actingAs($this->kasir)->post(route('hr.leaves.status', $leave), ['status' => 'approved'])->assertRedirect();

        // Owner approves Leave
        $this->actingAs($this->owner)->post(route('hr.leaves.status', $leave), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_kasir_can_manage_master_shifts_up_to_maximum_3(): void
    {
        // Defaults: 2 shifts auto-seeded (Shift Pagi & Shift Siang)
        $this->actingAs($this->kasir)->get(route('work_shifts.index'))->assertStatus(200);

        // Add 3rd shift -> succeeds
        $this->actingAs($this->kasir)->post(route('work_shifts.store'), [
            'name' => 'Shift Malam',
            'start_time' => '21:00',
            'end_time' => '07:00',
            'late_tolerance_minutes' => 15,
        ])->assertRedirect();

        $this->assertDatabaseCount('work_shifts', 3);

        // Attempt 4th shift -> blocked (max 3)
        $this->actingAs($this->kasir)->post(route('work_shifts.store'), [
            'name' => 'Shift Ekstra',
            'start_time' => '00:00',
            'end_time' => '06:00',
            'late_tolerance_minutes' => 10,
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('work_shifts', 3);
    }

    public function test_clock_in_auto_closes_previous_shift_handoff(): void
    {
        $empA = Employee::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'employee_code' => 'KRY-010',
            'name' => 'Salsa',
            'position' => 'Kasir',
            'default_shift' => 'Shift Pagi (07:00 - 14:00)',
            'base_salary' => 1800000,
            'allowance' => 300000,
            'is_active' => true,
        ]);

        $empB = Employee::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'employee_code' => 'KRY-011',
            'name' => 'Rina',
            'position' => 'Kasir',
            'default_shift' => 'Shift Siang (14:00 - 21:00)',
            'base_salary' => 1800000,
            'allowance' => 300000,
            'is_active' => true,
        ]);

        // Employee A clocks in for Shift Pagi
        $this->actingAs($this->kasir)->post(route('hr.attendances.clock_in'), [
            'employee_id' => $empA->id,
            'shift_name' => 'Shift Pagi (07:00 - 14:00)',
        ])->assertRedirect();

        $attA = HrAttendance::where('employee_id', $empA->id)->firstOrFail();
        $this->assertNull($attA->clock_out);

        // Employee B clocks in for Shift Siang -> auto-closes Employee A's open Shift Pagi
        $this->actingAs($this->kasir)->post(route('hr.attendances.clock_in'), [
            'employee_id' => $empB->id,
            'shift_name' => 'Shift Siang (14:00 - 21:00)',
        ])->assertRedirect();

        $this->assertNotNull($attA->fresh()->clock_out);
        $attB = HrAttendance::where('employee_id', $empB->id)->firstOrFail();
        $this->assertNull($attB->clock_out);
    }
}

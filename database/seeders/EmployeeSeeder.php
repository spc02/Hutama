<?php

namespace Database\Seeders;

use App\Modules\Business\Models\Branch;
use App\Modules\HR\Models\Employee;
use App\Modules\Tenant\Models\Tenant;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::first();
        if (! $tenant) {
            return;
        }

        $grabag = Branch::where('tenant_id', $tenant->id)
            ->where(fn ($q) => $q->where('code', 'CBG-GBG')->orWhere('name', 'like', '%Grabag%'))
            ->first();

        $banyuwangi = Branch::where('tenant_id', $tenant->id)
            ->where(fn ($q) => $q->where('code', 'CBG-BWI')->orWhere('name', 'like', '%Banyuwangi%'))
            ->first();

        $staffByBranch = [
            ['branch' => $grabag, 'names' => ['Alya', 'Titi', 'Dinda']],
            ['branch' => $banyuwangi, 'names' => ['Nila', 'Firda', 'Afis']],
        ];

        foreach ($staffByBranch as $group) {
            $branch = $group['branch'];
            if (! $branch) {
                continue;
            }

            foreach ($group['names'] as $idx => $name) {
                $seq = Employee::where('tenant_id', $tenant->id)->count() + 1;
                Employee::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'name' => $name,
                    ],
                    [
                        'employee_code' => 'KRY-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                        'position' => 'Kasir',
                        'default_shift' => $idx === 0 ? 'Shift Pagi (07:00 - 14:00)' : 'Shift Siang (14:00 - 21:00)',
                        'base_salary' => 1800000,
                        'allowance' => 300000,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}

<?php

namespace App\Modules\Sales\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\HR\Models\Employee;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\PharmacyCareRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PharmacyCareController extends Controller
{
    public const TYPES = [
        'swamedikasi' => 'Swamedikasi',
        'pio' => 'PIO',
        'konseling' => 'Konseling',
        'meso' => 'MESO',
        'home_care' => 'Home Care',
    ];

    public function index(Request $request): View
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId();

        $startDate = (string) $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = (string) $request->input('end_date', now()->toDateString());
        $search = trim((string) $request->input('q', ''));
        $selectedType = (string) $request->input('type', 'all');
        if ($selectedType !== 'all' && ! array_key_exists($selectedType, self::TYPES)) {
            $selectedType = 'all';
        }

        $baseQuery = PharmacyCareRecord::where('branch_id', $branchId)
            ->whereDate('service_date', '>=', $startDate)
            ->whereDate('service_date', '<=', $endDate)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('patient_name', 'like', "%{$search}%")
                        ->orWhere('complaint', 'like', "%{$search}%")
                        ->orWhere('action_taken', 'like', "%{$search}%")
                        ->orWhere('medicine_info', 'like', "%{$search}%")
                        ->orWhere('staff_name', 'like', "%{$search}%");
                });
            });

        $rawCounts = (clone $baseQuery)
            ->select('service_type', DB::raw('COUNT(*) as total'))
            ->groupBy('service_type')
            ->pluck('total', 'service_type');

        $typeCounts = [
            'all' => (int) $rawCounts->sum(),
            'swamedikasi' => (int) ($rawCounts['swamedikasi'] ?? 0),
            'pio' => (int) ($rawCounts['pio'] ?? 0),
            'konseling' => (int) ($rawCounts['konseling'] ?? 0),
            'meso' => (int) ($rawCounts['meso'] ?? 0),
            'home_care' => (int) ($rawCounts['home_care'] ?? 0),
        ];

        $records = (clone $baseQuery)
            ->when($selectedType !== 'all', fn ($q) => $q->where('service_type', $selectedType))
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $customers = Customer::where('is_active', true)->orderBy('name')->take(200)->get(['id', 'name', 'phone']);
        $products = Product::where('is_active', true)->orderBy('name')->take(200)->get(['id', 'name']);
        $staffOptions = Pharmacist::where('is_active', true)->pluck('name')
            ->merge(Employee::where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('is_active', true)->pluck('name'))
            ->push(auth()->user()->name)
            ->filter()
            ->unique()
            ->values();

        $types = self::TYPES;

        return view('modules.sales.pharmacy_care', compact(
            'records',
            'types',
            'typeCounts',
            'selectedType',
            'startDate',
            'endDate',
            'search',
            'customers',
            'products',
            'staffOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_date' => ['nullable', 'date'],
            'service_at' => ['nullable', 'date'],
            'service_type' => ['required', 'in:swamedikasi,pio,konseling,meso,home_care'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'patient_gender' => ['nullable', 'in:L,P'],
            'patient_phone' => ['nullable', 'string', 'max:30'],
            'complaint' => ['required', 'string', 'max:1000'],
            'pharmacist_assessment' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'medicine_info' => ['nullable', 'string', 'max:255'],
            'follow_up_date' => ['nullable', 'date'],
            'staff_name' => ['nullable', 'string', 'max:100'],
        ]);

        $rawAt = $validated['service_at'] ?? $validated['service_date'] ?? now()->toDateTimeString();
        $ts = strtotime((string) $rawAt) ?: time();

        PharmacyCareRecord::create([
            'tenant_id' => TenantContext::getTenantId() ?? auth()->user()->tenant_id,
            'branch_id' => TenantContext::getBranchId(),
            'service_date' => date('Y-m-d', $ts),
            'service_time' => date('H:i', $ts),
            'service_type' => $validated['service_type'],
            'customer_id' => $validated['customer_id'] ?? null,
            'patient_name' => trim($validated['patient_name']),
            'patient_age' => $validated['patient_age'] ?? null,
            'patient_gender' => $validated['patient_gender'] ?? null,
            'patient_phone' => ! empty($validated['patient_phone']) ? trim($validated['patient_phone']) : null,
            'complaint' => trim($validated['complaint']),
            'pharmacist_assessment' => ! empty($validated['pharmacist_assessment']) ? trim($validated['pharmacist_assessment']) : null,
            'action_taken' => ! empty($validated['action_taken']) ? trim($validated['action_taken']) : '-',
            'medicine_info' => ! empty($validated['medicine_info']) ? trim($validated['medicine_info']) : null,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'staff_name' => ! empty($validated['staff_name']) ? trim($validated['staff_name']) : auth()->user()->name,
            'user_id' => auth()->id(),
        ]);

        return back()->with('success', 'Catatan pelayanan kefarmasian berhasil disimpan.');
    }

    public function update(Request $request, PharmacyCareRecord $record): RedirectResponse
    {
        abort_unless((int) $record->branch_id === (int) TenantContext::getBranchId(), 403);

        $validated = $request->validate([
            'service_date' => ['nullable', 'date'],
            'service_at' => ['nullable', 'date'],
            'service_type' => ['required', 'in:swamedikasi,pio,konseling,meso,home_care'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'patient_gender' => ['nullable', 'in:L,P'],
            'patient_phone' => ['nullable', 'string', 'max:30'],
            'complaint' => ['required', 'string', 'max:1000'],
            'pharmacist_assessment' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'medicine_info' => ['nullable', 'string', 'max:255'],
            'follow_up_date' => ['nullable', 'date'],
            'staff_name' => ['nullable', 'string', 'max:100'],
        ]);

        $rawAt = $validated['service_at'] ?? $validated['service_date'] ?? $record->service_date?->toDateString() ?? now()->toDateTimeString();
        $ts = strtotime((string) $rawAt) ?: time();

        $record->update([
            'service_date' => date('Y-m-d', $ts),
            'service_time' => date('H:i', $ts),
            'service_type' => $validated['service_type'],
            'customer_id' => $validated['customer_id'] ?? null,
            'patient_name' => trim($validated['patient_name']),
            'patient_age' => $validated['patient_age'] ?? null,
            'patient_gender' => $validated['patient_gender'] ?? null,
            'patient_phone' => ! empty($validated['patient_phone']) ? trim($validated['patient_phone']) : null,
            'complaint' => trim($validated['complaint']),
            'pharmacist_assessment' => ! empty($validated['pharmacist_assessment']) ? trim($validated['pharmacist_assessment']) : null,
            'action_taken' => ! empty($validated['action_taken']) ? trim($validated['action_taken']) : '-',
            'medicine_info' => ! empty($validated['medicine_info']) ? trim($validated['medicine_info']) : null,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'staff_name' => ! empty($validated['staff_name']) ? trim($validated['staff_name']) : $record->staff_name,
        ]);

        return back()->with('success', 'Catatan pelayanan kefarmasian berhasil diperbarui.');
    }

    public function destroy(PharmacyCareRecord $record): RedirectResponse
    {
        abort_unless((int) $record->branch_id === (int) TenantContext::getBranchId(), 403);
        $record->delete();

        return back()->with('success', 'Catatan pelayanan kefarmasian berhasil dihapus.');
    }
}

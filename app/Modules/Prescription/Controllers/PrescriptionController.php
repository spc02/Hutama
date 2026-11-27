<?php

namespace App\Modules\Prescription\Controllers;

use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Prescription\Requests\StorePrescriptionRequest;
use App\Modules\Product\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function index(): View
    {
        $branchId = TenantContext::getBranchId();
        $prescriptions = Prescription::with(['doctor', 'pharmacist', 'items.product.baseUnit'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.prescription.index', compact('prescriptions'));
    }

    public function create(): View
    {
        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('baseUnit')->where('is_active', true)->orderBy('name')->get();

        return view('modules.prescription.create', compact('doctors', 'products'));
    }

    public function store(StorePrescriptionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();

        DB::transaction(function () use ($validated, $tenantId, $branchId) {
            $rxNumber = DocumentNumberGenerator::generate('prescription', $tenantId, $branchId, 'RXP');

            $prescription = Prescription::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'doctor_id' => $validated['doctor_id'],
                'prescription_number' => $rxNumber,
                'prescription_date' => $validated['prescription_date'],
                'patient_name' => $validated['patient_name'],
                'patient_age' => $validated['patient_age'] ?? null,
                'patient_gender' => $validated['patient_gender'] ?? null,
                'patient_address' => $validated['patient_address'] ?? null,
                'status' => 'pending',
            ]);

            foreach ($validated['items'] as $item) {
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'product_id' => $item['product_id'],
                    'quantity_prescribed' => (float) $item['quantity_prescribed'],
                    'quantity_dispensed' => 0,
                    'dosage_instructions' => $item['dosage_instructions'],
                ]);
            }
        });

        return redirect()->route('prescriptions.index')->with('success', 'Resep dokter baru berhasil didaftarkan dan menunggu skrining farmasi Apoteker.');
    }

    public function validatePrescription(Request $request, Prescription $prescription): RedirectResponse
    {
        $user = auth()->user();
        $pharmacist = Pharmacist::where('user_id', $user->id)->first();

        $prescription->update([
            'status' => 'validated',
            'pharmacist_id' => $pharmacist?->id,
            'pharmacist_notes' => $request->input('pharmacist_notes') ?? 'Resep telah diskrining dan divalidasi oleh Apoteker (Administratif, Farmasetik, Klinis OK).',
            'validated_at' => now(),
        ]);

        return back()->with('success', "Resep No {$prescription->prescription_number} berhasil divalidasi oleh Apoteker dan siap diproses di kasir POS.");
    }

    public function etiket(Prescription $prescription): View
    {
        $prescription->load(['doctor', 'pharmacist', 'items.product.baseUnit']);
        $tenant = TenantContext::getTenant();
        $branch = TenantContext::getBranch();

        $pharmacist = Pharmacist::where('branch_id', $prescription->branch_id)->where('is_active', true)->first();

        return view('modules.prescription.etiket', compact('prescription', 'tenant', 'branch', 'pharmacist'));
    }
}

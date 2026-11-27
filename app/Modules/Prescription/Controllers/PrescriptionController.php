<?php

namespace App\Modules\Prescription\Controllers;

use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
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

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'patient_name' => ['required', 'string', 'max:255'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'prescription_date' => ['required', 'date'],
            'patient_age' => ['nullable', 'integer', 'min:0'],
            'patient_gender' => ['nullable', 'string', 'in:L,P'],
            'patient_address' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity_prescribed' => ['required', 'numeric', 'min:0.01'],
            'items.*.dosage_instructions' => ['required', 'string', 'max:255'],
        ]);

        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();

        DB::transaction(function () use ($request, $tenantId, $branchId) {
            $rxNumber = DocumentNumberGenerator::generate('prescription', $tenantId, $branchId, 'RXP');

            $prescription = Prescription::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'doctor_id' => $request->input('doctor_id'),
                'prescription_number' => $rxNumber,
                'prescription_date' => $request->input('prescription_date'),
                'patient_name' => $request->input('patient_name'),
                'patient_age' => $request->input('patient_age'),
                'patient_gender' => $request->input('patient_gender'),
                'patient_address' => $request->input('patient_address'),
                'status' => 'pending',
            ]);

            foreach ($request->input('items') as $item) {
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

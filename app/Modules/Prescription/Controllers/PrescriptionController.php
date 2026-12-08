<?php

namespace App\Modules\Prescription\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\Customer;
use App\Modules\Business\Models\Doctor;
use App\Modules\Business\Models\Pharmacist;
use App\Modules\HR\Models\Employee;
use App\Modules\Inventory\Models\ProductBatch;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Prescription\Requests\StorePrescriptionRequest;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Services\SalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function __construct(
        protected SalesService $salesService
    ) {}

    public function index(): View
    {
        $branchId = TenantContext::getBranchId() ?? auth()->user()->current_branch_id ?? Branch::where('is_active', true)->value('id');
        $prescriptions = Prescription::with(['doctor', 'pharmacist', 'items.product.baseUnit', 'sale:id,prescription_id,invoice_number'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(15);

        return view('modules.prescription.index', compact('prescriptions'));
    }

    public function create(): View
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId() ?? auth()->user()->current_branch_id ?? Branch::where('is_active', true)->value('id');

        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $activeBranch = TenantContext::getBranch() ?? $branches->first();

        $doctors = Doctor::where('is_active', true)->orderBy('name')->get();
        $pharmacists = Pharmacist::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->take(200)->get();
        $employees = Employee::where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'position']);

        $stockByProduct = ProductBatch::where('branch_id', $branchId)
            ->where('status', 'active')
            ->where('current_stock', '>', 0)
            ->where('expired_date', '>=', now()->toDateString())
            ->selectRaw('product_id, SUM(current_stock) as total_stock')
            ->groupBy('product_id')
            ->pluck('total_stock', 'product_id');

        $products = Product::with(['baseUnit:id,code,name', 'marginCategory:id,name,markup_prescription'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) use ($stockByProduct) {
                $rxPrice = (float) ($p->prescription_price ?? 0);
                if ($rxPrice <= 0) {
                    $rxPrice = (float) $p->sell_price;
                    if ($p->marginCategory && (float) $p->buy_price > 0 && (float) $p->marginCategory->markup_prescription > 0) {
                        $rxPrice = round((float) $p->buy_price * (1 + ((float) $p->marginCategory->markup_prescription / 100)));
                    }
                }
                $p->rx_sell_price = $rxPrice;
                $p->available_stock = (float) ($stockByProduct[$p->id] ?? 0);

                return $p;
            });

        return view('modules.prescription.create', compact(
            'branches',
            'activeBranch',
            'doctors',
            'pharmacists',
            'customers',
            'employees',
            'products'
        ));
    }

    public function store(StorePrescriptionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $branchId = TenantContext::getBranchId() ?? auth()->user()->current_branch_id;
        $actionMode = $validated['action_mode'] ?? 'register';

        $patientName = trim((string) ($validated['patient_name'] ?? ''));
        if ($patientName === '' && ! empty($validated['customer_id'])) {
            $customer = Customer::find($validated['customer_id']);
            $patientName = $customer?->name ?? 'Pasien Umum';
        }
        if ($patientName === '') {
            $patientName = 'Pasien Umum';
        }

        $rGroups = collect($validated['r_groups'] ?? [])->filter(fn ($g) => ! empty($g['r_number']))->values();
        $jasaFarmasiTotal = (float) $rGroups->sum(fn ($g) => (float) ($g['pharmacy_fee'] ?? 0));
        $extraFee = (float) ($validated['extra_fee'] ?? 0);

        $rSummary = $rGroups->map(function ($g) {
            $fee = (float) ($g['pharmacy_fee'] ?? 0);
            $note = trim((string) ($g['notes'] ?? ''));

            return $g['r_number']
                .($fee > 0 ? ' (Jasa: Rp '.number_format($fee, 0, ',', '.').')' : '')
                .($note !== '' ? " - {$note}" : '');
        })->implode(' | ');

        try {
            $result = DB::transaction(function () use ($validated, $tenantId, $branchId, $actionMode, $patientName, $jasaFarmasiTotal, $extraFee, $rSummary) {
                $rxNumber = DocumentNumberGenerator::generate('prescription', $tenantId, $branchId, 'RXP');
                $rxDate = date('Y-m-d', strtotime($validated['prescription_date']));

                $prescription = Prescription::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'doctor_id' => $validated['doctor_id'],
                    'pharmacist_id' => $validated['pharmacist_id'] ?? null,
                    'prescription_number' => $rxNumber,
                    'prescription_date' => $rxDate,
                    'patient_name' => $patientName,
                    'patient_age' => $validated['patient_age'] ?? null,
                    'patient_gender' => $validated['patient_gender'] ?? null,
                    'patient_address' => $validated['patient_address'] ?? null,
                    'status' => $actionMode === 'dispense' ? 'completed' : 'pending',
                    'pharmacist_notes' => $rSummary !== '' ? $rSummary : ($validated['notes'] ?? null),
                    'validated_at' => $actionMode === 'dispense' ? now() : null,
                ]);

                $checkoutItems = [];
                $itemsSubtotal = 0.0;

                foreach ($validated['items'] as $item) {
                    $qty = (float) $item['quantity_prescribed'];
                    $rPrefix = ! empty($item['r_number']) ? "[{$item['r_number']}] " : '';

                    PrescriptionItem::create([
                        'prescription_id' => $prescription->id,
                        'product_id' => $item['product_id'],
                        'quantity_prescribed' => $qty,
                        'quantity_dispensed' => $actionMode === 'dispense' ? $qty : 0,
                        'dosage_instructions' => $item['dosage_instructions'],
                        'notes' => $rPrefix !== '' ? trim($rPrefix) : null,
                    ]);

                    if ($actionMode === 'dispense') {
                        $prod = Product::with('marginCategory')->find($item['product_id']);
                        $defaultRxPrice = (float) ($prod?->prescription_price ?? 0);
                        if ($defaultRxPrice <= 0) {
                            $defaultRxPrice = (float) ($prod?->sell_price ?? 0);
                            if ($prod?->marginCategory && (float) $prod->buy_price > 0 && (float) $prod->marginCategory->markup_prescription > 0) {
                                $defaultRxPrice = round((float) $prod->buy_price * (1 + ((float) $prod->marginCategory->markup_prescription / 100)));
                            }
                        }
                        $unitPrice = array_key_exists('unit_price', $item) && $item['unit_price'] !== null && $item['unit_price'] !== ''
                            ? (float) $item['unit_price']
                            : $defaultRxPrice;
                        $itemsSubtotal += ($qty * $unitPrice);

                        $checkoutItems[] = [
                            'product_id' => $item['product_id'],
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                        ];
                    }
                }

                $sale = null;
                if ($actionMode === 'dispense') {
                    $discType = $validated['discount_type'] ?? 'none';
                    $discVal = (float) ($validated['discount_value'] ?? 0);
                    $grossBase = $itemsSubtotal + $jasaFarmasiTotal + $extraFee;
                    $discountAmount = 0.0;
                    if ($discType === 'nominal') {
                        $discountAmount = min($grossBase, max(0, $discVal));
                    } elseif ($discType === 'percent') {
                        $discountAmount = round($grossBase * (min(100, max(0, $discVal)) / 100), 2);
                    }

                    $noteParts = array_filter([
                        ! empty($validated['external_invoice_code']) ? 'Ext: '.$validated['external_invoice_code'] : null,
                        ! empty($validated['warehouse_location']) ? 'Lokasi: '.$validated['warehouse_location'] : null,
                        ! empty($validated['sales_channel']) ? 'Kanal: '.$validated['sales_channel'] : null,
                        $jasaFarmasiTotal > 0 ? 'Jasa Farmasi: Rp '.number_format($jasaFarmasiTotal, 0, ',', '.') : null,
                        $extraFee > 0 ? 'Biaya Tambahan: Rp '.number_format($extraFee, 0, ',', '.') : null,
                        $rSummary !== '' ? $rSummary : null,
                        ! empty($validated['notes']) ? $validated['notes'] : null,
                    ]);

                    $checkoutPayload = [
                        'items' => $checkoutItems,
                        'customer_id' => $validated['customer_id'] ?? null,
                        'prescription_id' => $prescription->id,
                        'staff_name' => $validated['staff_name'] ?? null,
                        'sale_type' => 'prescription',
                        'payment_method' => $validated['payment_method'] ?? 'cash',
                        'payment_details' => $validated['payment_details'] ?? [],
                        'discount_amount' => $discountAmount,
                        'extra_fee' => $jasaFarmasiTotal + $extraFee,
                        'due_date' => $validated['due_date'] ?? null,
                        'notes' => implode(' | ', $noteParts),
                    ];
                    if (array_key_exists('amount_paid', $validated) && $validated['amount_paid'] !== null && $validated['amount_paid'] !== '') {
                        $checkoutPayload['amount_paid'] = (float) $validated['amount_paid'];
                    }

                    $sale = $this->salesService->checkout($checkoutPayload);
                }

                return ['prescription' => $prescription, 'sale' => $sale];
            });
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }

        if ($result['sale'] && $request->boolean('print_receipt')) {
            return redirect()->route('sales.receipt', $result['sale']->id);
        }

        if ($result['sale']) {
            return redirect()->route('prescriptions.index')->with(
                'success',
                "Penjualan Resep {$result['prescription']->prescription_number} berhasil ditebus & disimpan (Faktur {$result['sale']->invoice_number})."
            );
        }

        return redirect()->route('prescriptions.index')->with(
            'success',
            'Resep dokter baru berhasil didaftarkan dan menunggu skrining farmasi Apoteker.'
        );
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

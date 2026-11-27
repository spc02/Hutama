<?php

namespace App\Modules\Purchasing\Controllers;

use App\Core\Exceptions\BusinessRuleException;
use App\Core\Support\DocumentNumberGenerator;
use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Purchasing\Requests\PayPayableRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class PayableController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    public function index(): View
    {
        $branchId = TenantContext::getBranchId();
        $invoices = PurchaseInvoice::with(['supplier'])
            ->where('branch_id', $branchId)
            ->where('payment_status', '!=', 'paid')
            ->orderBy('due_date', 'asc')
            ->paginate(15);

        $totalHutang = PurchaseInvoice::where('branch_id', $branchId)->sum('balance_due');

        return view('modules.purchasing.payables', compact('invoices', 'totalHutang'));
    }

    public function showPayForm(PurchaseInvoice $invoice): View
    {
        $branchId = TenantContext::getBranchId();
        abort_if((int) $invoice->branch_id !== (int) $branchId, 403);
        $invoice->load('supplier');

        return view('modules.purchasing.payables_pay', compact('invoice'));
    }

    public function pay(PayPayableRequest $request, PurchaseInvoice $invoice): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId();
        $branchId = TenantContext::getBranchId();
        abort_if((int) $invoice->branch_id !== (int) $branchId, 403);

        $validated = $request->validated();
        $userId = auth()->id();
        $amount = (float) $validated['amount'];

        try {
            DB::transaction(function () use ($invoice, $validated, $amount, $tenantId, $branchId, $userId): void {
                $lockedInvoice = PurchaseInvoice::where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->findOrFail($invoice->id);

                if ((float) $lockedInvoice->balance_due <= 0) {
                    throw new BusinessRuleException('Hutang faktur ini sudah lunas.');
                }

                if ($amount > (float) $lockedInvoice->balance_due + 0.01) {
                    throw new BusinessRuleException('Nominal pembayaran melebihi sisa hutang.');
                }

                $payNumber = DocumentNumberGenerator::generate('supplier_payment', $tenantId, $branchId, 'PAY/SUP');

                SupplierPayment::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'supplier_id' => $lockedInvoice->supplier_id,
                    'purchase_invoice_id' => $lockedInvoice->id,
                    'payment_number' => $payNumber,
                    'payment_date' => $validated['payment_date'],
                    'amount' => $amount,
                    'payment_method' => $validated['payment_method'],
                    'user_id' => $userId,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $newPaid = (float) $lockedInvoice->amount_paid + $amount;
                $newBalance = max(0, (float) $lockedInvoice->grand_total - $newPaid);
                $status = $newBalance <= 0.01 ? 'paid' : 'partial';

                $lockedInvoice->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'payment_status' => $status,
                ]);

                $creditAccount = $validated['payment_method'] === 'cash' ? '1-1001' : '1-1002';
                $this->accountingService->postJournal(
                    description: "Pelunasan Hutang Supplier {$lockedInvoice->supplier->name} [Faktur {$lockedInvoice->invoice_number}]",
                    lines: [
                        ['account_code' => '2-1001', 'debit' => $amount, 'credit' => 0, 'memo' => 'Debit Hutang Usaha'],
                        ['account_code' => $creditAccount, 'debit' => 0, 'credit' => $amount, 'memo' => 'Kredit Kas/Bank Keluar'],
                    ],
                    referenceType: 'supplier_payment',
                    referenceId: $lockedInvoice->id,
                    entryDate: $validated['payment_date'],
                    tenantId: $tenantId,
                    branchId: $branchId
                );
            });

            return redirect()->route('purchasing.payables')->with('success', 'Pembayaran hutang sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat dan diposting ke Jurnal Akuntansi.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan sistem, silakan hubungi admin.');
        }
    }
}

<?php

namespace App\Modules\HR\Controllers;

use App\Core\Support\TenantContext;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\AccountingService;
use App\Modules\Business\Models\Branch;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Models\WorkShift;
use App\Modules\HR\Models\Employee;
use App\Modules\HR\Models\HrAttendance;
use App\Modules\HR\Models\HrLeave;
use App\Modules\HR\Models\HrPayroll;
use App\Modules\User\Services\AccessControlService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HrController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    private function resolveBranchScope(Request $request): array
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $canAll = (bool) ($user?->is_super_admin || $user?->hasPermissionToAccessAllBranches());
        $branches = Branch::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('id')->get();

        $selectedBranchId = $canAll
            ? $request->input('branch_id', 'all')
            : (string) (TenantContext::getBranchId() ?? $user->current_branch_id);

        return [$tenantId, $canAll, $branches, $selectedBranchId];
    }

    // --- 1. ABSENSI ---
    public function attendances(Request $request): View
    {
        [$tenantId, $canAll, $branches, $selectedBranchId] = $this->resolveBranchScope($request);
        $date = $request->input('date', now()->toDateString());
        $month = $request->input('month', Carbon::parse($date)->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

        $employees = Employee::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with('branch:id,name')
            ->orderBy('name')
            ->get(['id', 'tenant_id', 'branch_id', 'name', 'position']);

        $todayAttendances = HrAttendance::where('tenant_id', $tenantId)
            ->whereDate('attendance_date', $date)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with(['employee:id,name,position,branch_id', 'employee.branch:id,name'])
            ->latest('clock_in')
            ->get();

        $monthlyAgg = HrAttendance::where('tenant_id', $tenantId)
            ->whereBetween('attendance_date', [$monthStart, $monthEnd])
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->selectRaw("
                employee_id,
                SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir_count,
                SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as telat_count,
                SUM(CASE WHEN status IN ('izin', 'sakit') THEN 1 ELSE 0 END) as izin_count,
                SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as alpha_count,
                COALESCE(SUM(late_minutes), 0) as total_late_minutes
            ")
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $monthlyEmployeeSummary = $employees->map(function ($emp) use ($monthlyAgg) {
            $agg = $monthlyAgg->get($emp->id);
            $hadir = (int) ($agg->hadir_count ?? 0);
            $telat = (int) ($agg->telat_count ?? 0);

            return [
                'name' => $emp->name,
                'position' => $emp->position,
                'branch_name' => $emp->branch->name ?? '-',
                'hadir' => $hadir,
                'telat' => $telat,
                'total_masuk' => $hadir + $telat,
                'izin_sakit' => (int) ($agg->izin_count ?? 0),
                'alpha' => (int) ($agg->alpha_count ?? 0),
                'late_minutes' => (int) ($agg->total_late_minutes ?? 0),
            ];
        })->values();

        $monthAttendances = HrAttendance::where('tenant_id', $tenantId)
            ->whereBetween('attendance_date', [$monthStart, $monthEnd])
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with(['employee:id,name,position,branch_id', 'employee.branch:id,name'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('clock_in')
            ->paginate(15)
            ->withQueryString();

        $canManageHr = AccessControlService::can(auth()->user(), 'hr.manage');
        $workShifts = WorkShift::ensureDefaults($tenantId)->where('is_active', true)->values();

        return view('modules.hr.attendances', compact(
            'branches',
            'selectedBranchId',
            'canAll',
            'date',
            'month',
            'employees',
            'todayAttendances',
            'monthlyEmployeeSummary',
            'monthAttendances',
            'canManageHr',
            'workShifts'
        ));
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'new_employee_name' => ['nullable', 'string', 'max:120'],
            'shift_name' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $branchId = TenantContext::getBranchId() ?? $user->current_branch_id;
        $now = now();
        $today = $now->toDateString();

        $workShifts = WorkShift::ensureDefaults($tenantId)->where('is_active', true)->values();

        // Auto-detect shift from current time (allow up to 60 min early arrival before shift start_time)
        $detectedShift = null;
        if (! empty($validated['shift_name'])) {
            $detectedShift = $workShifts->first(fn ($ws) => $ws->label === $validated['shift_name'] || str_contains($validated['shift_name'], $ws->name));
        }

        if (! $detectedShift && $workShifts->isNotEmpty()) {
            $nowTime = $now->format('H:i');
            $detectedShift = $workShifts->first(function ($ws) use ($nowTime) {
                $earlyStart = Carbon::createFromFormat('H:i', $ws->start_time)->subMinutes(60)->format('H:i');
                $earlyEnd = Carbon::createFromFormat('H:i', $ws->end_time)->subMinutes(60)->format('H:i');

                return $earlyStart <= $earlyEnd
                    ? ($nowTime >= $earlyStart && $nowTime < $earlyEnd)
                    : ($nowTime >= $earlyStart || $nowTime < $earlyEnd);
            });

            if (! $detectedShift) {
                $detectedShift = $workShifts->first(function ($ws) use ($nowTime) {
                    return $ws->start_time <= $ws->end_time
                        ? ($nowTime >= $ws->start_time && $nowTime < $ws->end_time)
                        : ($nowTime >= $ws->start_time || $nowTime < $ws->end_time);
                }) ?? $workShifts->first();
            }
        }

        $resolvedShiftName = $detectedShift?->label ?? ($validated['shift_name'] ?: ($now->hour < 14 ? 'Shift Pagi (07:00 - 14:00)' : 'Shift Siang (14:00 - 21:00)'));

        if (! empty($validated['employee_id'])) {
            $employee = Employee::where('tenant_id', $tenantId)->findOrFail($validated['employee_id']);
        } elseif (! empty($validated['new_employee_name']) && trim($validated['new_employee_name']) !== '') {
            $name = trim($validated['new_employee_name']);
            $employee = Employee::firstOrCreate(
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'name' => $name],
                [
                    'employee_code' => 'KRY-'.str_pad((string) (Employee::where('tenant_id', $tenantId)->count() + 1), 3, '0', STR_PAD_LEFT),
                    'position' => 'Kasir',
                    'default_shift' => $resolvedShiftName,
                    'base_salary' => 0,
                    'allowance' => 0,
                    'is_active' => true,
                ]
            );
        } else {
            return back()->with('error', 'Silakan pilih atau ketik nama karyawan terlebih dahulu.');
        }

        $existing = HrAttendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existing && $existing->clock_in) {
            return back()->with('error', "{$employee->name} sudah absen masuk hari ini pada pukul {$existing->clock_in->format('H:i')}.");
        }

        $isLate = false;
        $lateMinutes = 0;
        if ($detectedShift) {
            $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$today} {$detectedShift->start_time}");
            $deadlineCarbon = $startCarbon->copy()->addMinutes($detectedShift->late_tolerance_minutes);
            if ($now->gt($deadlineCarbon)) {
                $isLate = true;
                $lateMinutes = (int) $startCarbon->diffInMinutes($now);
            }
        } elseif (str_contains($resolvedShiftName, 'Pagi')) {
            $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$today} 07:00");
            if ($now->gt($startCarbon->copy()->addMinutes(15))) {
                $isLate = true;
                $lateMinutes = (int) $startCarbon->diffInMinutes($now);
            }
        } elseif (str_contains($resolvedShiftName, 'Siang')) {
            $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$today} 14:00");
            if ($now->gt($startCarbon->copy()->addMinutes(15))) {
                $isLate = true;
                $lateMinutes = (int) $startCarbon->diffInMinutes($now);
            }
        }

        // Auto-handoff: close any open attendance from a different shift in the same branch today
        HrAttendance::where('tenant_id', $tenantId)
            ->where('branch_id', $employee->branch_id)
            ->whereDate('attendance_date', $today)
            ->where('employee_id', '!=', $employee->id)
            ->where('shift_name', '!=', $resolvedShiftName)
            ->whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->update(['clock_out' => $now]);

        HrAttendance::updateOrCreate(
            ['employee_id' => $employee->id, 'attendance_date' => $today],
            [
                'tenant_id' => $tenantId,
                'branch_id' => $employee->branch_id,
                'shift_name' => $resolvedShiftName,
                'clock_in' => $now,
                'status' => $isLate ? 'terlambat' : 'hadir',
                'late_minutes' => $lateMinutes,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $user->id,
            ]
        );

        $statusLabel = $isLate ? "Terlambat {$lateMinutes} menit" : 'Hadir Tepat Waktu';

        return back()->with('success', "Absen masuk {$employee->name} ({$resolvedShiftName}) tercatat pukul {$now->format('H:i')} ({$statusLabel}).");
    }

    public function clockOut(HrAttendance $attendance): RedirectResponse
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        abort_unless((int) $attendance->tenant_id === (int) $tenantId, 403);

        if ($attendance->clock_out) {
            return back()->with('error', 'Karyawan ini sudah melakukan absen pulang.');
        }

        $now = now();
        $attendance->update([
            'clock_out' => $now,
        ]);

        return back()->with('success', "Absen pulang {$attendance->employee->name} tercatat pukul {$now->format('H:i')}.");
    }

    public function storeAttendanceManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'shift_name' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:hadir,terlambat,izin,sakit,alpha'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $employee = Employee::where('tenant_id', $tenantId)->findOrFail($validated['employee_id']);

        HrAttendance::updateOrCreate(
            ['employee_id' => $employee->id, 'attendance_date' => $validated['attendance_date']],
            [
                'tenant_id' => $tenantId,
                'branch_id' => $employee->branch_id,
                'shift_name' => $validated['shift_name'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $user->id,
            ]
        );

        return back()->with('success', "Data absensi {$employee->name} tanggal {$validated['attendance_date']} berhasil disimpan.");
    }

    // --- 2. CUTI & IZIN ---
    public function leaves(Request $request): View
    {
        [$tenantId, $canAll, $branches, $selectedBranchId] = $this->resolveBranchScope($request);

        $employees = Employee::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with('branch')
            ->orderBy('name')
            ->get();

        $leaves = HrLeave::where('tenant_id', $tenantId)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with(['employee.branch', 'approver'])
            ->latest('created_at')
            ->paginate(20);

        $canApprove = AccessControlService::can(auth()->user(), 'hr.manage');

        return view('modules.hr.leaves', compact(
            'branches',
            'selectedBranchId',
            'canAll',
            'employees',
            'leaves',
            'canApprove'
        ));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['required', 'in:cuti,izin,sakit,lembur'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $employee = Employee::where('tenant_id', $tenantId)->findOrFail($validated['employee_id']);

        $totalDays = Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) + 1;

        HrLeave::create([
            'tenant_id' => $tenantId,
            'branch_id' => $employee->branch_id,
            'employee_id' => $employee->id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', "Pengajuan {$validated['leave_type']} untuk {$employee->name} ({$totalDays} hari) berhasil dikirim.");
    }

    public function updateLeaveStatus(Request $request, HrLeave $leave): RedirectResponse
    {
        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        abort_unless((int) $leave->tenant_id === (int) $tenantId, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'approval_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $leave->update([
            'status' => $validated['status'],
            'approved_by' => $user->id,
            'approved_at' => now(),
            'approval_notes' => $validated['approval_notes'] ?? null,
        ]);

        $label = $validated['status'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pengajuan {$leave->leave_type} {$leave->employee->name} telah {$label}.");
    }

    // --- 3. PENGGAJIAN (PAYROLL) ---
    public function payroll(Request $request): View
    {
        [$tenantId, $canAll, $branches, $selectedBranchId] = $this->resolveBranchScope($request);
        $periodMonth = $request->input('month', now()->format('Y-m'));

        $payrolls = HrPayroll::where('tenant_id', $tenantId)
            ->where('period_month', $periodMonth)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with(['employee.branch'])
            ->orderBy('id')
            ->get();

        $totalNet = (float) $payrolls->sum('net_salary');
        $totalPaid = (float) $payrolls->where('status', 'paid')->sum('net_salary');
        $totalDraft = (float) $payrolls->where('status', 'draft')->sum('net_salary');

        return view('modules.hr.payroll', compact(
            'branches',
            'selectedBranchId',
            'canAll',
            'periodMonth',
            'payrolls',
            'totalNet',
            'totalPaid',
            'totalDraft'
        ));
    }

    public function generatePayroll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'branch_id' => ['nullable', 'string'],
        ]);

        $user = auth()->user();
        $tenantId = TenantContext::getTenantId() ?? $user->tenant_id;
        $periodMonth = $validated['period_month'];
        $branchFilter = $validated['branch_id'] ?? 'all';

        $employees = Employee::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($branchFilter !== 'all' && is_numeric($branchFilter), fn ($q) => $q->where('branch_id', (int) $branchFilter))
            ->get();

        if ($employees->isEmpty()) {
            return back()->with('error', 'Belum ada data karyawan aktif. Silakan tambahkan karyawan terlebih dahulu.');
        }

        $latePenaltyPerDay = max(0.0, (float) (PharmacySetting::getValue($tenantId, 'hr_late_deduction_per_day', null, '0') ?? 0));

        $createdCount = 0;
        DB::transaction(function () use ($employees, $periodMonth, $tenantId, $user, $latePenaltyPerDay, &$createdCount) {
            foreach ($employees as $emp) {
                $presentDays = HrAttendance::where('employee_id', $emp->id)
                    ->where('attendance_date', 'like', "{$periodMonth}%")
                    ->whereIn('status', ['hadir', 'terlambat'])
                    ->count();

                $lateDays = HrAttendance::where('employee_id', $emp->id)
                    ->where('attendance_date', 'like', "{$periodMonth}%")
                    ->where('status', 'terlambat')
                    ->count();

                $lateDeduction = round($lateDays * $latePenaltyPerDay, 2);

                $existing = HrPayroll::where('employee_id', $emp->id)
                    ->where('period_month', $periodMonth)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if ($existing->status === 'draft') {
                        $net = (float) $emp->base_salary + (float) $emp->allowance + (float) $existing->bonus_overtime - (float) $existing->deduction_kasbon - $lateDeduction;
                        $existing->update([
                            'base_salary' => $emp->base_salary,
                            'allowance' => $emp->allowance,
                            'late_deduction' => $lateDeduction,
                            'present_days' => $presentDays,
                            'late_days' => $lateDays,
                            'net_salary' => max(0, $net),
                        ]);
                    }

                    continue;
                }

                $net = (float) $emp->base_salary + (float) $emp->allowance - $lateDeduction;
                HrPayroll::create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $emp->branch_id,
                    'employee_id' => $emp->id,
                    'period_month' => $periodMonth,
                    'base_salary' => $emp->base_salary,
                    'allowance' => $emp->allowance,
                    'bonus_overtime' => 0,
                    'deduction_kasbon' => 0,
                    'late_deduction' => $lateDeduction,
                    'net_salary' => max(0, $net),
                    'present_days' => $presentDays,
                    'late_days' => $lateDays,
                    'status' => 'draft',
                    'created_by' => $user->id,
                ]);
                $createdCount++;
            }
        });

        return redirect()->route('hr.payroll', ['month' => $periodMonth, 'branch_id' => $branchFilter])
            ->with('success', "Daftar gaji periode {$periodMonth} berhasil disiapkan ({$createdCount} karyawan baru digenerate).");
    }

    public function updatePayroll(Request $request, HrPayroll $payroll): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        abort_unless((int) $payroll->tenant_id === (int) $tenantId, 403);

        $validated = $request->validate([
            'bonus_overtime' => ['required', 'numeric', 'min:0'],
            'deduction_kasbon' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = DB::transaction(function () use ($payroll, $tenantId, $validated) {
            $lockedPayroll = HrPayroll::where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($payroll->id);

            if ($lockedPayroll->status === 'paid') {
                return false;
            }

            $net = (float) $lockedPayroll->base_salary
                + (float) $lockedPayroll->allowance
                + (float) $validated['bonus_overtime']
                - (float) $validated['deduction_kasbon']
                - (float) $lockedPayroll->late_deduction;

            $lockedPayroll->update([
                'bonus_overtime' => $validated['bonus_overtime'],
                'deduction_kasbon' => $validated['deduction_kasbon'],
                'net_salary' => max(0, $net),
                'notes' => $validated['notes'] ?? null,
            ]);

            return true;
        });

        if (! $updated) {
            return back()->with('error', 'Gaji yang sudah dibayar tidak bisa diubah.');
        }

        return back()->with('success', "Komponen gaji {$payroll->employee->name} berhasil diperbarui.");
    }

    public function markPayrollPaid(HrPayroll $payroll): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        abort_unless((int) $payroll->tenant_id === (int) $tenantId, 403);

        $paid = DB::transaction(function () use ($payroll, $tenantId) {
            $lockedPayroll = HrPayroll::with('employee:id,name')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($payroll->id);

            if ($lockedPayroll->status === 'paid') {
                return false;
            }

            $paidDate = now()->toDateString();
            $lockedPayroll->update([
                'status' => 'paid',
                'paid_date' => $paidDate,
            ]);

            $netSalary = (float) $lockedPayroll->net_salary;
            if ($netSalary > 0) {
                $empName = $lockedPayroll->employee?->name ?? 'Karyawan';
                $this->accountingService->postJournal(
                    description: "Pembayaran Gaji {$empName} ({$lockedPayroll->period_month})",
                    lines: [
                        ['account_code' => '6-1001', 'debit' => $netSalary, 'credit' => 0, 'memo' => "Beban Gaji {$empName} ({$lockedPayroll->period_month})"],
                        ['account_code' => '1-1001', 'debit' => 0, 'credit' => $netSalary, 'memo' => "Pembayaran Gaji Kas {$empName} ({$lockedPayroll->period_month})"],
                    ],
                    referenceType: 'HrPayroll',
                    referenceId: $lockedPayroll->id,
                    entryDate: $paidDate,
                    tenantId: $tenantId,
                    branchId: $lockedPayroll->branch_id
                );
            }

            return true;
        });

        if (! $paid) {
            return back()->with('error', "Gaji {$payroll->employee->name} periode {$payroll->period_month} sudah dibayar sebelumnya.");
        }

        return back()->with('success', "Gaji {$payroll->employee->name} ditandai sudah dibayar.");
    }

    // --- 4. DATA KARYAWAN ---
    public function employees(Request $request): View
    {
        [$tenantId, $canAll, $branches, $selectedBranchId] = $this->resolveBranchScope($request);

        $employees = Employee::where('tenant_id', $tenantId)
            ->when($selectedBranchId !== 'all', fn ($q) => $q->where('branch_id', (int) $selectedBranchId))
            ->with('branch')
            ->orderBy('branch_id')
            ->orderBy('name')
            ->get();

        $workShifts = WorkShift::ensureDefaults($tenantId)->where('is_active', true)->values();

        return view('modules.hr.employees', compact('branches', 'selectedBranchId', 'canAll', 'employees', 'workShifts'));
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:40'],
            'default_shift' => ['required', 'string', 'max:50'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'allowance' => ['required', 'numeric', 'min:0'],
            'join_date' => ['nullable', 'date'],
        ]);

        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        $code = 'KRY-'.str_pad((string) (Employee::where('tenant_id', $tenantId)->count() + 1), 3, '0', STR_PAD_LEFT);

        Employee::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'employee_code' => $code,
            'is_active' => true,
        ]));

        return back()->with('success', "Karyawan {$validated['name']} berhasil ditambahkan.");
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()->tenant_id;
        abort_unless((int) $employee->tenant_id === (int) $tenantId, 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:40'],
            'default_shift' => ['required', 'string', 'max:50'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'allowance' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $employee->update([
            'branch_id' => $validated['branch_id'],
            'name' => $validated['name'],
            'position' => $validated['position'],
            'phone' => $validated['phone'] ?? null,
            'default_shift' => $validated['default_shift'],
            'base_salary' => $validated['base_salary'],
            'allowance' => $validated['allowance'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Data karyawan {$employee->name} berhasil diperbarui.");
    }
}

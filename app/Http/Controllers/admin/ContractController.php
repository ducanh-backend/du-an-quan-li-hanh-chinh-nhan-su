<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContractController extends Controller
{
    /**
     * Hiển thị danh sách Hợp đồng Lao động
     */
    public function index(Request $request)
    {
        // Tự động đồng bộ tạo hợp đồng ban đầu cho các nhân sự đã có từ trước nhưng chưa có bản ghi hợp đồng
        $employeesWithoutContracts = Employee::doesntHave('contracts')->get();
        foreach ($employeesWithoutContracts as $emp) {
            $startDate = $emp->hire_date ? \Carbon\Carbon::parse($emp->hire_date) : now();
            $endDate = match ($emp->contract_type) {
                'Thử việc 2 tháng' => $startDate->copy()->addMonths(2),
                'Hợp đồng 1 năm' => $startDate->copy()->addYear(),
                'Hợp đồng 3 năm' => $startDate->copy()->addYears(3),
                default => null,
            };
            $nextNumber = Contract::withTrashed()->count() + 1;
            $code = 'HD-' . $startDate->format('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            while (Contract::withTrashed()->where('contract_code', $code)->exists()) {
                $nextNumber++;
                $code = 'HD-' . $startDate->format('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            }
            Contract::create([
                'employee_id' => $emp->id,
                'contract_code' => $code,
                'contract_type' => $emp->contract_type ?: 'Hợp đồng 1 năm',
                'base_salary' => $emp->base_salary ?? 0,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate ? $endDate->toDateString() : null,
                'status' => $emp->status === 'resigned' ? 'terminated' : 'active',
                'notes' => 'Hợp đồng đồng bộ tự động từ hồ sơ nhân sự.',
            ]);
        }

        $query = Contract::with(['employee.department']);

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('contract_code', 'like', "%{$keyword}%")
                  ->orWhere('contract_type', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQuery) use ($keyword) {
                      $empQuery->where('full_name', 'like', "%{$keyword}%")
                               ->orWhere('employee_code', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('contract_type')) {
            $query->where('contract_type', $request->contract_type);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $contracts = $query->latest()->paginate($perPage)->withQueryString();

        $activeCount = Contract::where('status', 'active')->count();
        $expiredCount = Contract::where('status', 'expired')->count();
        $terminatedCount = Contract::where('status', 'terminated')->count();

        return view('admin.contracts.index', compact(
            'contracts',
            'activeCount',
            'expiredCount',
            'terminatedCount'
        ));
    }

    /**
     * Xem Bản Hợp đồng Lao động Điện tử A4 (e-Contract) & Ký điện tử 2 bên
     */
    public function show(Contract $contract)
    {
        $contract->load('employee.department');

        return view('admin.contracts.show', compact('contract'));
    }

    /**
     * Xử lý Ký điện tử (E-Signature) lên Hợp đồng Lao động cho Bên A (Công ty/HCNS) hoặc Bên B (Người lao động)
     */
    public function sign(Request $request, Contract $contract)
    {
        $validated = $request->validate([
            'party' => ['required', Rule::in(['employer', 'employee'])],
            'signer_name' => ['nullable', 'string', 'max:120'],
            'signature_data' => ['required', 'string'],
        ], [
            'signature_data.required' => 'Vui lòng ký vào bảng chữ ký điện tử trước khi xác nhận.',
        ]);

        if ($validated['party'] === 'employer') {
            $contract->update([
                'employer_signer_name' => $validated['signer_name'] ?: 'Trưởng phòng Hành chính - Nhân sự',
                'employer_signature' => $validated['signature_data'],
                'employer_signed_at' => now(),
            ]);
            $msg = 'Đại diện Phòng Hành chính - Nhân sự (Bên A) đã ký số và đóng dấu hợp đồng thành công!';
        } else {
            $contract->update([
                'employee_signature' => $validated['signature_data'],
                'employee_signed_at' => now(),
            ]);
            $msg = 'Người lao động (Bên B) đã ký điện tử lên hợp đồng thành công!';
        }

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', $msg);
    }

    /**
     * Form ký Hợp đồng Lao động mới
     */
    public function create(Request $request)
    {
        $employees = Employee::with('department')->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        $nextNumber = Contract::withTrashed()->count() + 1;
        $suggestedCode = 'HD-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.contracts.create', compact('employees', 'selectedEmployeeId', 'suggestedCode'));
    }

    /**
     * Lưu Hợp đồng mới & đồng bộ sang Hồ sơ Nhân sự
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'contract_code' => ['required', 'string', 'max:30', 'unique:contracts,contract_code'],
            'contract_type' => ['required', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Contract::STATUS_LABELS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự ký hợp đồng.',
            'contract_code.required' => 'Vui lòng nhập số hợp đồng.',
            'contract_code.unique' => 'Số hợp đồng này đã tồn tại.',
            'contract_type.required' => 'Vui lòng chọn loại hợp đồng.',
            'base_salary.required' => 'Vui lòng nhập mức lương cơ bản.',
            'start_date.required' => 'Vui lòng chọn ngày hiệu lực.',
            'end_date.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày hiệu lực.',
        ]);

        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));

        if ($validated['status'] === 'active') {
            Contract::where('employee_id', $validated['employee_id'])
                ->where('status', 'active')
                ->update(['status' => 'expired']);
        }

        $contract = Contract::create($validated);

        $employee = Employee::find($validated['employee_id']);
        if ($employee) {
            if ($validated['status'] === 'active') {
                $empStatus = str_contains(mb_strtolower($validated['contract_type']), 'thử việc') ? 'probation' : 'active';
                $employee->update([
                    'contract_type' => $validated['contract_type'],
                    'base_salary' => $validated['base_salary'],
                    'status' => $empStatus,
                ]);
            } elseif ($validated['status'] === 'terminated') {
                $employee->update(['status' => 'resigned']);
            }
        }

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã khởi tạo hợp đồng điện tử "' . $contract->contract_code . '". Vui lòng kiểm tra văn bản và thực hiện ký số!');
    }

    /**
     * Form chỉnh sửa / thanh lý Hợp đồng
     */
    public function edit(Contract $contract)
    {
        $contract->load('employee.department');
        $employees = Employee::with('department')->orderBy('full_name')->get();

        return view('admin.contracts.edit', compact('contract', 'employees'));
    }

    /**
     * Cập nhật Hợp đồng Lao động
     */
    public function update(Request $request, Contract $contract)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'contract_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('contracts', 'contract_code')->ignore($contract->id),
            ],
            'contract_type' => ['required', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Contract::STATUS_LABELS))],
            'terminated_at' => ['nullable', 'date'],
            'termination_reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'contract_code.required' => 'Vui lòng nhập số hợp đồng.',
            'contract_code.unique' => 'Số hợp đồng này đã tồn tại.',
            'end_date.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày hiệu lực.',
        ]);

        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));
        if ($validated['status'] === 'terminated' && empty($validated['terminated_at'])) {
            $validated['terminated_at'] = now()->toDateString();
        }

        $contract->update($validated);

        $employee = Employee::find($validated['employee_id']);
        if ($employee) {
            if ($validated['status'] === 'terminated') {
                $employee->update(['status' => 'resigned']);
            } elseif ($validated['status'] === 'active') {
                $empStatus = str_contains(mb_strtolower($validated['contract_type']), 'thử việc') ? 'probation' : 'active';
                $employee->update([
                    'contract_type' => $validated['contract_type'],
                    'base_salary' => $validated['base_salary'],
                    'status' => $empStatus,
                ]);
            }
        }

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã cập nhật hợp đồng "' . $contract->contract_code . '" thành công!');
    }

    /**
     * Chấm dứt Hợp đồng nhanh khi nhân viên nghỉ hẳn công ty
     */
    public function terminate(Request $request, Contract $contract)
    {
        $contract->update([
            'status' => 'terminated',
            'terminated_at' => now()->toDateString(),
            'termination_reason' => $request->input('termination_reason', 'Chấm dứt hợp đồng lao động theo nguyện vọng / quyết định nghỉ việc.'),
        ]);

        if ($contract->employee) {
            $contract->employee->update([
                'status' => 'resigned',
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Đã chấm dứt hợp đồng "' . $contract->contract_code . '" và chuyển trạng thái nhân sự "' . ($contract->employee->full_name ?? '') . '" sang Đã nghỉ việc!');
    }

    /**
     * Xóa mềm Hợp đồng
     */
    public function destroy(Contract $contract)
    {
        $code = $contract->contract_code;
        $contract->delete();

        return redirect()
            ->route('admin.contracts.index')
            ->with('success', 'Đã xóa hợp đồng "' . $code . '" khỏi danh sách hiển thị!');
    }
}

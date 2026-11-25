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
     * Form ký Hợp đồng Lao động mới
     */
    public function create(Request $request)
    {
        $employees = Employee::with('department')->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        $nextNumber = Contract::count() + 1;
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
        $contract = Contract::create($validated);

        // Đồng bộ loại hợp đồng, mức lương & trạng thái sang hồ sơ nhân sự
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
            ->route('admin.contracts.index')
            ->with('success', 'Đã ký hợp đồng "' . $contract->contract_code . '" thành công và đồng bộ hồ sơ nhân sự!');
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

        // Nếu hợp đồng chuyển sang Đã chấm dứt -> Tự động chuyển trạng thái nhân viên sang Đã nghỉ việc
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
            ->route('admin.contracts.index')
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
     * Xóa Hợp đồng
     */
    public function destroy(Contract $contract)
    {
        $code = $contract->contract_code;
        $contract->delete();

        return redirect()
            ->route('admin.contracts.index')
            ->with('success', 'Đã xóa hợp đồng "' . $code . '" khỏi hệ thống!');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    /**
     * Hiển thị danh sách Đơn xin nghỉ phép (có lọc từ khóa, trạng thái, khoảng ngày & số bản ghi/trang)
     */
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['employee.department']);
        $user = Auth::user();
        $managerDeptId = $user->isManager() ? ($user->employee?->department_id ?: -1) : null;

        if ($managerDeptId !== null) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $managerDeptId));
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('reason', 'like', "%{$keyword}%")
                  ->orWhere('leave_type', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQuery) use ($keyword) {
                      $empQuery->where('full_name', 'like', "%{$keyword}%")
                               ->orWhere('employee_code', 'like', "%{$keyword}%")
                               ->orWhere('phone', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('leave_type')) {
            $query->where('leave_type', $request->leave_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('start_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('end_date', '<=', $request->to_date);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $leaveRequests = $query->latest()->paginate($perPage)->withQueryString();
        $employees = $managerDeptId !== null
            ? Employee::where('department_id', $managerDeptId)->orderBy('full_name')->get()
            : Employee::orderBy('full_name')->get();

        $countBase = LeaveRequest::query();
        if ($managerDeptId !== null) {
            $countBase->whereHas('employee', fn ($q) => $q->where('department_id', $managerDeptId));
        }
        $pendingCount = (clone $countBase)->where('status', 'pending')->count();
        $approvedCount = (clone $countBase)->where('status', 'approved')->count();
        $rejectedCount = (clone $countBase)->where('status', 'rejected')->count();

        return view('admin.leave_requests.index', compact(
            'leaveRequests',
            'employees',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    public function create(Request $request)
    {
        $employees = Employee::with('department')->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        return view('admin.leave_requests.create', compact('employees', 'selectedEmployeeId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type' => ['required', 'string', 'max:100'],
            'leave_session' => ['nullable', Rule::in(array_keys(LeaveRequest::SESSIONS))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(LeaveRequest::STATUS_LABELS))],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự xin nghỉ phép.',
            'employee_id.exists' => 'Nhân sự đã chọn không tồn tại.',
            'leave_type.required' => 'Vui lòng chọn loại nghỉ phép.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu nghỉ.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc nghỉ.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu nghỉ.',
            'reason.required' => 'Vui lòng nhập lý do xin nghỉ phép.',
        ]);

        $session = $validated['leave_session'] ?? 'full_day';
        $validated['leave_session'] = $session;
        if (in_array($session, ['morning', 'afternoon'], true)) {
            $validated['end_date'] = $validated['start_date'];
            $validated['total_days'] = 0.5;
        } else {
            $start = Carbon::parse($validated['start_date']);
            $end = Carbon::parse($validated['end_date']);
            $validated['total_days'] = $start->diffInDays($end) + 1;
        }

        LeaveRequest::create($validated);

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Đã lập đơn xin nghỉ phép (' . $validated['total_days'] . ' ngày) thành công!');
    }

    public function edit(LeaveRequest $leaveRequest)
    {
        $leaveRequest->load('employee.department');
        $employees = Employee::with('department')->orderBy('full_name')->get();

        return view('admin.leave_requests.edit', compact('leaveRequest', 'employees'));
    }

    public function update(Request $request, LeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type' => ['required', 'string', 'max:100'],
            'leave_session' => ['nullable', Rule::in(array_keys(LeaveRequest::SESSIONS))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(LeaveRequest::STATUS_LABELS))],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự xin nghỉ phép.',
            'leave_type.required' => 'Vui lòng chọn loại nghỉ phép.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu nghỉ.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc nghỉ.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu nghỉ.',
            'reason.required' => 'Vui lòng nhập lý do xin nghỉ phép.',
        ]);

        $session = $validated['leave_session'] ?? 'full_day';
        $validated['leave_session'] = $session;
        if (in_array($session, ['morning', 'afternoon'], true)) {
            $validated['end_date'] = $validated['start_date'];
            $validated['total_days'] = 0.5;
        } else {
            $start = Carbon::parse($validated['start_date']);
            $end = Carbon::parse($validated['end_date']);
            $validated['total_days'] = $start->diffInDays($end) + 1;
        }

        $leaveRequest->update($validated);

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Đã cập nhật đơn xin nghỉ phép của nhân sự "' . ($leaveRequest->employee->full_name ?? '') . '" thành công!');
    }

    public function updateStatus(Request $request, LeaveRequest $leaveRequest)
    {
        $leaveRequest->load('employee');
        $user = Auth::user();
        if ($user->isManager() && $leaveRequest->employee?->department_id !== $user->employee?->department_id) {
            abort(403, 'Trưởng phòng ban chỉ có quyền duyệt đơn nghỉ phép của nhân sự trong phòng mình.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'pending'])],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $leaveRequest->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? $leaveRequest->admin_note,
        ]);

        $statusText = LeaveRequest::STATUS_LABELS[$validated['status']] ?? $validated['status'];

        return redirect()
            ->back()
            ->with('success', 'Đã chuyển trạng thái đơn nghỉ phép của "' . ($leaveRequest->employee->full_name ?? '') . '" sang: ' . $statusText . '!');
    }

    public function destroy(LeaveRequest $leaveRequest)
    {
        $employeeName = $leaveRequest->employee->full_name ?? 'Nhân sự';
        $leaveRequest->delete();

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('success', 'Đã xóa đơn xin nghỉ phép của "' . $employeeName . '" khỏi hệ thống!');
    }
}

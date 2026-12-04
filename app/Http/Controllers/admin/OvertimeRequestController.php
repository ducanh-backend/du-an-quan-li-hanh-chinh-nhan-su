<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OvertimeRequestController extends Controller
{
    /**
     * Danh sách Tờ trình & Phiếu đăng ký Làm thêm giờ (OT)
     */
    public function index(Request $request)
    {
        $query = OvertimeRequest::with(['employee.department']);
        $user = Auth::user();

        // Cô lập dữ liệu cho Trưởng phòng ban (manager): Chỉ thấy tờ trình OT của đúng phòng ban mình!
        if ($user->isManager()) {
            $deptId = $user->employee?->department_id;
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $deptId ?: -1));
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('request_code', 'like', "%{$keyword}%")
                  ->orWhere('reason', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQuery) use ($keyword) {
                      $empQuery->where('full_name', 'like', "%{$keyword}%")
                               ->orWhere('employee_code', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('hr_status')) {
            $query->where('hr_status', $request->hr_status);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $overtimeRequests = $query->latest()->paginate($perPage)->withQueryString();

        $pendingCount = OvertimeRequest::where('hr_status', 'pending')->count();
        $approvedCount = OvertimeRequest::where('hr_status', 'approved')->count();

        return view('admin.overtime_requests.index', compact(
            'overtimeRequests',
            'pendingCount',
            'approvedCount'
        ));
    }

    /**
     * Form trình Đơn Đăng ký Làm thêm giờ (OT) mới
     */
    public function create(Request $request)
    {
        $employees = Employee::with('department')->whereIn('status', ['active', 'probation'])->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        $nextNumber = OvertimeRequest::withTrashed()->count() + 1;
        $suggestedCode = 'OT-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.overtime_requests.create', compact('employees', 'selectedEmployeeId', 'suggestedCode'));
    }

    /**
     * Lưu Đơn OT mới & Chuyển sang Bản Điện tử A4 để Ký duyệt 2 cấp
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'request_code' => ['required', 'string', 'max:30', 'unique:overtime_requests,request_code'],
            'employee_id' => ['required', 'exists:employees,id'],
            'ot_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'ot_type' => ['required', 'string', 'max:100'],
            'reason' => ['required', 'string', 'max:1500'],
            'deliverable' => ['nullable', 'string', 'max:255'],
        ], [
            'request_code.required' => 'Vui lòng nhập số hiệu tờ trình OT.',
            'request_code.unique' => 'Số hiệu tờ trình này đã tồn tại.',
            'employee_id.required' => 'Vui lòng chọn nhân sự đăng ký OT.',
            'ot_date.required' => 'Vui lòng chọn ngày làm thêm giờ.',
            'start_time.required' => 'Vui lòng nhập giờ bắt đầu tăng ca.',
            'end_time.required' => 'Vui lòng nhập giờ kết thúc tăng ca.',
            'reason.required' => 'Vui lòng nhập lý do & nội dung công việc làm thêm giờ.',
        ]);

        $start = Carbon::createFromFormat('H:i', substr($validated['start_time'], 0, 5));
        $end = Carbon::createFromFormat('H:i', substr($validated['end_time'], 0, 5));
        $minutes = $end->greaterThan($start) ? $start->diffInMinutes($end) : 60;
        $totalHours = max(0.5, round($minutes / 60, 1));

        $employee = Employee::with('department')->find($validated['employee_id']);

        $ot = OvertimeRequest::create([
            'request_code' => strtoupper(trim($validated['request_code'])),
            'employee_id' => $validated['employee_id'],
            'ot_date' => $validated['ot_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'total_hours' => $totalHours,
            'ot_type' => $validated['ot_type'],
            'reason' => $validated['reason'],
            'deliverable' => $validated['deliverable'] ?: 'Hoàn thành đúng tiến độ công việc được giao',
            'employee_signed_at' => now(),
            'manager_status' => 'pending',
            'manager_signer_name' => $employee->department->manager_name ?? 'Trưởng bộ phận chuyên môn',
            'hr_status' => 'pending',
            'hr_signer_name' => 'Trưởng phòng Hành chính - Nhân sự',
        ]);

        return redirect()
            ->route('admin.overtime-requests.show', $ot->id)
            ->with('success', 'Đã khởi tạo Tờ trình & Phiếu đăng ký OT điện tử "' . $ot->request_code . '" (' . $totalHours . ' giờ). Vui lòng thực hiện ký duyệt điện tử!');
    }

    /**
     * Xem Tờ trình & Phiếu đăng ký Làm thêm giờ Điện tử A4 (Full 5 Mục + 3 Cột Chữ ký số)
     */
    public function show(OvertimeRequest $overtimeRequest)
    {
        $overtimeRequest->load('employee.department');
        $user = Auth::user();
        if ($user->isManager() && $overtimeRequest->employee?->department_id !== $user->employee?->department_id) {
            abort(403, 'Trưởng phòng ban chỉ có quyền xem Tờ trình OT của nhân sự thuộc phòng ban mình.');
        }

        $company = CompanySetting::current();
        $otTemplate = DocumentTemplate::defaultFor('overtime');

        return view('admin.overtime_requests.show', compact('overtimeRequest', 'company', 'otTemplate'));
    }

    /**
     * Xử lý Ký duyệt Điện tử (E-Signature) cho Trưởng bộ phận (manager) hoặc Phòng Hành chính (hr) hoặc Người lập đơn (employee)
     */
    public function sign(Request $request, OvertimeRequest $overtimeRequest)
    {
        $overtimeRequest->load('employee.department');
        $user = Auth::user();

        $validated = $request->validate([
            'role' => ['required', Rule::in(['employee', 'manager', 'hr'])],
            'decision' => ['nullable', Rule::in(['approved', 'rejected'])],
            'signer_name' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'signature_data' => ['required', 'string'],
        ], [
            'signature_data.required' => 'Vui lòng ký vào bảng vẽ chữ ký điện tử trước khi xác nhận.',
        ]);

        // Kiểm soát thẩm quyền ký theo đúng Vai trò RBAC
        if ($user->isManager()) {
            if ($overtimeRequest->employee?->department_id !== $user->employee?->department_id) {
                abort(403, 'Bạn chỉ có quyền ký xác nhận OT cho nhân sự trong phòng ban mình.');
            }
            if ($validated['role'] !== 'manager') {
                abort(403, 'Trưởng phòng ban chỉ có thẩm quyền ký Cấp 1 (Trưởng bộ phận), không được ký thay Phòng Hành chính!');
            }
        }

        $decision = $validated['decision'] ?? 'approved';

        if ($validated['role'] === 'employee') {
            $overtimeRequest->update([
                'employee_signature' => $validated['signature_data'],
                'employee_signed_at' => now(),
            ]);
            $msg = 'Người lập đơn đã ký điện tử xác nhận cam kết làm thêm giờ!';
        } elseif ($validated['role'] === 'manager') {
            $overtimeRequest->update([
                'manager_status' => $decision,
                'manager_signer_name' => $validated['signer_name'] ?: ($overtimeRequest->employee->department->manager_name ?? 'Trưởng bộ phận'),
                'manager_signature' => $validated['signature_data'],
                'manager_signed_at' => now(),
            ]);
            $msg = 'Trưởng bộ phận đã ký số xác nhận tờ trình OT thành công!';
        } else {
            $overtimeRequest->update([
                'hr_status' => $decision,
                'hr_signer_name' => $validated['signer_name'] ?: 'Trưởng phòng Hành chính - Nhân sự',
                'hr_signature' => $validated['signature_data'],
                'hr_signed_at' => now(),
                'admin_note' => $validated['admin_note'] ?: 'Phòng Hành chính - Nhân sự đã thẩm định hồ sơ, xác nhận đủ điều kiện tính giờ làm thêm theo quy chế công ty.',
            ]);
            $msg = 'Phòng Hành chính - Nhân sự đã ký số phê duyệt và đóng dấu đỏ chốt giờ OT thành công!';
        }

        ActivityLog::record(
            'Tăng ca (OT)',
            'Ký duyệt Đơn OT',
            'Đơn OT [' . $overtimeRequest->request_code . '] được ký xác nhận bởi vai trò ' . strtoupper($validated['role']) . ' (' . $decision . ').'
        );

        return redirect()
            ->route('admin.overtime-requests.show', $overtimeRequest->id)
            ->with('success', $msg);
    }

    /**
     * Xóa mềm Đơn OT
     */
    public function destroy(OvertimeRequest $overtimeRequest)
    {
        $code = $overtimeRequest->request_code;
        $overtimeRequest->delete();

        return redirect()
            ->route('admin.overtime-requests.index')
            ->with('success', 'Đã xóa tờ trình OT "' . $code . '" khỏi danh sách hiển thị!');
    }
}

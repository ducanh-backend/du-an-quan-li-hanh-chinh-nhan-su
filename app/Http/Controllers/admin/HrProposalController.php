<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\HrProposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class HrProposalController extends Controller
{
    /**
     * Danh sách Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính thức
     */
    public function index(Request $request)
    {
        $query = HrProposal::with(['employee.department', 'proposedDepartment', 'creator', 'contract']);
        $user = Auth::user();
        $managerDeptId = $user->isManager() ? ($user->employee?->department_id ?: -1) : null;

        if ($managerDeptId !== null) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $managerDeptId));
        }

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('proposal_code', 'like', "%{$kw}%")
                  ->orWhere('proposed_position', 'like', "%{$kw}%")
                  ->orWhere('reason', 'like', "%{$kw}%")
                  ->orWhereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$kw}%")->orWhere('employee_code', 'like', "%{$kw}%"));
            });
        }

        if ($request->filled('proposal_type')) {
            $query->where('proposal_type', $request->proposal_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $proposals = $query->latest()->paginate($perPage)->withQueryString();

        $baseCount = HrProposal::query();
        if ($managerDeptId !== null) {
            $baseCount->whereHas('employee', fn ($q) => $q->where('department_id', $managerDeptId));
        }
        $pendingHrCount = (clone $baseCount)->where('status', 'pending_hr')->count();
        $pendingDirectorCount = (clone $baseCount)->where('status', 'pending_director')->count();
        $approvedCount = (clone $baseCount)->where('status', 'approved')->count();

        return view('admin.hr_proposals.index', compact(
            'proposals',
            'pendingHrCount',
            'pendingDirectorCount',
            'approvedCount'
        ));
    }

    /**
     * Form lập Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính thức
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $empQuery = Employee::with('department')->whereIn('status', ['active', 'probation', 'on_leave'])->orderBy('full_name');
        if ($user->isManager()) {
            $empQuery->where('department_id', $user->employee?->department_id ?: -1);
        }

        $employees = $empQuery->get();
        $departments = Department::orderBy('name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        $nextNum = HrProposal::withTrashed()->count() + 1;
        $suggestedCode = 'TTNS-' . date('Y') . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        return view('admin.hr_proposals.create', compact(
            'employees',
            'departments',
            'selectedEmployeeId',
            'suggestedCode'
        ));
    }

    /**
     * Lưu Tờ trình Đề xuất mới
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'proposal_code' => ['required', 'string', 'max:40', 'unique:hr_proposals,proposal_code'],
            'employee_id' => ['required', 'exists:employees,id'],
            'proposal_type' => ['required', Rule::in(array_keys(HrProposal::TYPES))],
            'proposed_position' => ['nullable', 'string', 'max:120'],
            'proposed_department_id' => ['nullable', 'exists:departments,id'],
            'proposed_salary' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'promote_to_role' => ['nullable', Rule::in(['', 'employee', 'manager', 'hr_staff'])],
            'reason' => ['required', 'string', 'max:2000'],
        ], [
            'proposal_code.required' => 'Vui lòng nhập số hiệu tờ trình.',
            'proposal_code.unique' => 'Số hiệu tờ trình này đã tồn tại.',
            'employee_id.required' => 'Vui lòng chọn nhân sự được đề xuất.',
            'proposed_salary.required' => 'Vui lòng nhập mức lương đề xuất.',
            'effective_date.required' => 'Vui lòng chọn ngày dự kiến áp dụng.',
            'reason.required' => 'Vui lòng nhập đánh giá thành tích & lý do đề xuất.',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        if ($user->isManager() && $employee->department_id !== $user->employee?->department_id) {
            abort(403, 'Trưởng phòng ban chỉ được lập Tờ trình đề xuất cho nhân sự thuộc phòng ban mình.');
        }

        // Nếu HCNS / Admin lập trực tiếp -> chuyển thẳng sang Chờ Giám đốc duyệt; nếu Manager lập -> Chờ HCNS thẩm định trước
        $initialStatus = $user->canManageHr() ? 'pending_director' : 'pending_hr';

        $proposal = HrProposal::create([
            'proposal_code' => strtoupper(trim($validated['proposal_code'])),
            'employee_id' => $employee->id,
            'proposal_type' => $validated['proposal_type'],
            'current_position' => $employee->position_title,
            'proposed_position' => $validated['proposed_position'] ?: $employee->position_title,
            'current_department_id' => $employee->department_id,
            'proposed_department_id' => $validated['proposed_department_id'] ?: $employee->department_id,
            'current_salary' => $employee->base_salary ?? 0,
            'proposed_salary' => $validated['proposed_salary'],
            'effective_date' => $validated['effective_date'],
            'assign_as_dept_manager' => $request->boolean('assign_as_dept_manager'),
            'promote_to_role' => $validated['promote_to_role'] ?: null,
            'reason' => $validated['reason'],
            'status' => $initialStatus,
            'created_by' => $user->id,
            'hr_reviewed_by' => $user->canManageHr() ? $user->id : null,
            'hr_reviewed_at' => $user->canManageHr() ? now() : null,
            'hr_note' => $user->canManageHr() ? 'Phòng Hành chính - Nhân sự lập tờ trình và thẩm định khung lương hợp lệ.' : null,
        ]);

        ActivityLog::record(
            'Tờ trình Nhân sự',
            'Lập Tờ trình Đề xuất',
            'Đã lập tờ trình [' . $proposal->proposal_code . '] (' . $proposal->type_label . ') cho nhân sự ' . $employee->full_name . '.'
        );

        return redirect()
            ->route('admin.hr-proposals.show', $proposal->id)
            ->with('success', 'Đã lập Tờ trình "' . $proposal->proposal_code . '" thành công!');
    }

    /**
     * Xem Bản A4 Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính thức
     */
    public function show(HrProposal $hrProposal)
    {
        $hrProposal->load([
            'employee.department',
            'currentDepartment',
            'proposedDepartment',
            'creator',
            'hrReviewer',
            'approver',
            'contract',
        ]);

        $user = Auth::user();
        if ($user->isManager() && $hrProposal->employee?->department_id !== $user->employee?->department_id) {
            abort(403, 'Bạn chỉ có quyền xem Tờ trình của nhân sự trong phòng ban mình.');
        }

        $company = CompanySetting::current();

        return view('admin.hr_proposals.show', compact('hrProposal', 'company'));
    }

    /**
     * Cấp 1 — Phòng HCNS (hr_staff / admin) thẩm định quỹ lương & chuyển trình Giám đốc
     */
    public function hrReview(Request $request, HrProposal $hrProposal)
    {
        if (!Auth::user()->canManageHr()) {
            abort(403, 'Chỉ Phòng Hành chính - Nhân sự mới có quyền thẩm định Tờ trình đề xuất.');
        }

        if ($hrProposal->status !== 'pending_hr') {
            return redirect()->back()->with('error', 'Tờ trình này không ở trạng thái Chờ HCNS thẩm định.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['forward', 'reject'])],
            'hr_note' => ['required', 'string', 'max:1000'],
        ], [
            'hr_note.required' => 'Vui lòng nhập ý kiến thẩm định quỹ lương & nhân sự của Phòng HCNS.',
        ]);

        $nextStatus = $validated['decision'] === 'forward' ? 'pending_director' : 'rejected';

        $hrProposal->update([
            'status' => $nextStatus,
            'hr_reviewed_by' => Auth::id(),
            'hr_reviewed_at' => now(),
            'hr_note' => $validated['hr_note'],
        ]);

        ActivityLog::record(
            'Tờ trình Nhân sự',
            $nextStatus === 'pending_director' ? 'HCNS Thẩm định & Trình Giám đốc' : 'HCNS Từ chối Tờ trình',
            'Tờ trình [' . $hrProposal->proposal_code . '] (' . ($hrProposal->employee->full_name ?? '') . '): ' . $validated['hr_note']
        );

        return redirect()
            ->route('admin.hr-proposals.show', $hrProposal->id)
            ->with('success', $nextStatus === 'pending_director'
                ? 'Đã thẩm định và trình Tờ trình "' . $hrProposal->proposal_code . '" lên Giám đốc phê duyệt!'
                : 'Đã từ chối Tờ trình "' . $hrProposal->proposal_code . '".');
    }

    /**
     * Cấp 2 — Giám đốc (admin) phê duyệt & chốt mức lương cuối cùng (sau đó HCNS bấm 1-click tạo HĐ/Phụ lục)
     */
    public function directorDecision(Request $request, HrProposal $hrProposal)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc mới có thẩm quyền phê duyệt Tờ trình Đề xuất Lương & Bổ nhiệm.');
        }

        if (!in_array($hrProposal->status, ['pending_hr', 'pending_director'], true)) {
            return redirect()->back()->with('error', 'Tờ trình này đã được xử lý trước đó.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'approved_salary' => ['nullable', 'numeric', 'min:0'],
            'director_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $isApproved = $validated['decision'] === 'approve';
        $finalSalary = $isApproved
            ? ($validated['approved_salary'] !== null && $validated['approved_salary'] !== '' ? $validated['approved_salary'] : $hrProposal->proposed_salary)
            : null;

        $hrProposal->update([
            'status' => $isApproved ? 'approved' : 'rejected',
            'approved_salary' => $finalSalary,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'director_note' => $validated['director_note'] ?: ($isApproved ? 'Đồng ý phê duyệt đề xuất. Giao Phòng HCNS lập Hợp đồng/Phụ lục theo quy định.' : 'Chưa phù hợp thời điểm hiện tại.'),
        ]);

        ActivityLog::record(
            'Tờ trình Nhân sự',
            $isApproved ? 'Giám đốc Phê duyệt Tờ trình' : 'Giám đốc Từ chối Tờ trình',
            'Tờ trình [' . $hrProposal->proposal_code . '] của ' . ($hrProposal->employee->full_name ?? '')
                . ($isApproved ? (' — Mức lương chốt: ' . number_format((float) $finalSalary, 0, ',', '.') . ' đ.') : ' — Từ chối.')
        );

        return redirect()
            ->route('admin.hr-proposals.show', $hrProposal->id)
            ->with('success', $isApproved
                ? 'Giám đốc đã phê duyệt Tờ trình "' . $hrProposal->proposal_code . '"! Phòng HCNS có thể bấm nút bên dưới để khởi tạo ngay Hợp đồng/Phụ lục.'
                : 'Giám đốc đã từ chối Tờ trình "' . $hrProposal->proposal_code . '".');
    }

    /**
     * Xóa mềm Tờ trình (chỉ khi chưa duyệt)
     */
    public function destroy(HrProposal $hrProposal)
    {
        if (in_array($hrProposal->status, ['approved', 'completed'], true)) {
            return redirect()->back()->with('error', 'Không thể xóa Tờ trình đã được Giám đốc phê duyệt hoặc đã tạo Hợp đồng!');
        }

        $code = $hrProposal->proposal_code;
        $hrProposal->delete();

        return redirect()
            ->route('admin.hr-proposals.index')
            ->with('success', 'Đã xóa Tờ trình "' . $code . '"!');
    }
}

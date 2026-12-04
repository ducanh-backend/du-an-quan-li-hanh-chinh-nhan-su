<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Contract;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\HrProposal;
use App\Models\LeaveRequest;
use App\Models\MeetingRoom;
use App\Models\OvertimeRequest;
use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class EmployeePortalController extends Controller
{
    /**
     * Lấy Hồ sơ Nhân sự gắn với tài khoản đang đăng nhập
     */
    private function currentEmployee(): ?Employee
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user->employee_id) {
            return Employee::with('department')->find($user->employee_id);
        }

        // Thử tự động khớp theo email nếu chưa gán
        $emp = Employee::with('department')->where('email', $user->email)->first();
        if ($emp) {
            $user->update(['employee_id' => $emp->id]);
        }

        return $emp;
    }

    /**
     * Cổng Nhân viên Tự phục vụ (/portal):
     * Tự bấm Check-in/Check-out, gửi Đơn nghỉ phép, trình Đơn OT và xem/ký Hợp đồng điện tử
     */
    public function index()
    {
        $employee = $this->currentEmployee();

        $todayAttendance = null;
        $recentAttendances = collect();
        $leaveRequests = collect();
        $overtimeRequests = collect();
        $contracts = collect();
        $assignedAssets = collect();
        $hrProposals = collect();

        if ($employee) {
            $todayAttendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('work_date', now()->toDateString())
                ->first();

            $recentAttendances = Attendance::where('employee_id', $employee->id)
                ->orderByDesc('work_date')
                ->limit(10)
                ->get();

            $leaveRequests = LeaveRequest::where('employee_id', $employee->id)
                ->latest()
                ->limit(10)
                ->get();

            $overtimeRequests = OvertimeRequest::where('employee_id', $employee->id)
                ->latest()
                ->limit(10)
                ->get();

            // Nhân viên CHỈ nhìn thấy các hợp đồng đã gửi ký hoặc đã có hiệu lực (ẩn hoàn toàn bản Nháp đang soạn của HCNS)
            $contracts = Contract::where('employee_id', $employee->id)
                ->where('status', '!=', 'draft')
                ->latest()
                ->get();

            if (Schema::hasTable('assets')) {
                $assignedAssets = Asset::where('employee_id', $employee->id)
                    ->where('status', 'assigned')
                    ->orderByDesc('assigned_at')
                    ->get();
            }

            if (Schema::hasTable('hr_proposals')) {
                $hrProposals = HrProposal::where('employee_id', $employee->id)
                    ->latest()
                    ->limit(10)
                    ->get();
            }
        }

        return view('client.portal.index', compact(
            'employee',
            'todayAttendance',
            'recentAttendances',
            'leaveRequests',
            'overtimeRequests',
            'contracts',
            'assignedAssets',
            'hrProposals'
        ));
    }

    /**
     * Nhân viên tự bấm Check-in (Vào ca)
     */
    public function checkIn()
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'Tài khoản của bạn chưa được liên kết với Hồ sơ Nhân sự nào (Email tài khoản cần trùng với Email nhân sự do Phòng Hành chính tạo).');
        }

        $today = now()->toDateString();
        $nowTime = now()->format('H:i');

        $existing = Attendance::withTrashed()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $today)
            ->first();

        if ($existing && !$existing->trashed() && $existing->check_in) {
            return back()->with('error', 'Hôm nay bạn đã bấm Check-in lúc ' . substr($existing->check_in, 0, 5) . ' rồi!');
        }

        // Quy định vào ca chuẩn trước 08:15 là Đúng giờ, sau 08:15 là Đi muộn
        $status = now()->format('H:i') > '08:15' ? 'late' : 'present';

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update([
                'check_in' => $nowTime,
                'status' => $status,
                'note' => 'Nhân viên tự Check-in trên Cổng nội bộ.',
            ]);
        } else {
            Attendance::create([
                'employee_id' => $employee->id,
                'work_date' => $today,
                'check_in' => $nowTime,
                'work_hours' => 0,
                'status' => $status,
                'note' => 'Nhân viên tự Check-in trên Cổng nội bộ.',
            ]);
        }

        return back()->with('success', 'Check-in thành công lúc ' . $nowTime . '! Chúc bạn một ngày làm việc hiệu quả.');
    }

    /**
     * Nhân viên tự bấm Check-out (Tan ca) -> Tự động tính số giờ công ghi thẳng về Admin
     */
    public function checkOut()
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'Tài khoản của bạn chưa liên kết Hồ sơ Nhân sự.');
        }

        $today = now()->toDateString();
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $today)
            ->first();

        if (!$attendance || !$attendance->check_in) {
            return back()->with('error', 'Bạn chưa bấm Check-in hôm nay nên không thể Check-out!');
        }

        $nowTime = now()->format('H:i');
        $in = Carbon::createFromFormat('H:i', substr($attendance->check_in, 0, 5));
        $out = Carbon::createFromFormat('H:i', $nowTime);
        $hours = $out->greaterThan($in) ? round($in->diffInMinutes($out) / 60, 1) : 0;
        $workHours = $hours > 6 ? max(0, $hours - 1) : $hours;

        $attendance->update([
            'check_out' => $nowTime,
            'work_hours' => $workHours,
        ]);

        return back()->with('success', 'Check-out thành công lúc ' . $nowTime . ' (Ghi nhận ' . $workHours . ' giờ công).');
    }

    /**
     * Nhân viên tự gửi Đơn xin nghỉ phép -> Chuyển thẳng về Admin ở trạng thái Chờ duyệt
     */
    public function storeLeaveRequest(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'Tài khoản của bạn chưa liên kết Hồ sơ Nhân sự.');
        }

        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:100'],
            'leave_session' => ['nullable', 'in:full_day,morning,afternoon'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu nghỉ.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'reason.required' => 'Vui lòng nhập lý do xin nghỉ phép.',
        ]);

        $session = $validated['leave_session'] ?? 'full_day';
        if (in_array($session, ['morning', 'afternoon'], true)) {
            $validated['end_date'] = $validated['start_date'];
            $totalDays = 0.5;
        } else {
            $totalDays = Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) + 1;
        }

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => $validated['leave_type'],
            'leave_session' => $session,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()
            ->route('client.portal')
            ->with('success', 'Đã gửi Tờ trình Nghỉ phép (' . $totalDays . ' ngày) tới Quản lý & Phòng Hành chính chờ phê duyệt!');
    }

    /**
     * Nhân viên tự trình Tờ trình Đề xuất Tăng lương / Xét chuyển chính thức
     */
    public function storeHrProposal(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'Tài khoản của bạn chưa liên kết Hồ sơ Nhân sự.');
        }

        $validated = $request->validate([
            'proposal_type' => ['required', 'in:probation_to_official,salary_adjustment,promotion'],
            'proposed_salary' => ['required', 'numeric', 'min:0'],
            'proposed_position' => ['nullable', 'string', 'max:120'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'proposed_salary.required' => 'Vui lòng nhập mức lương mong muốn đề xuất.',
            'effective_date.required' => 'Vui lòng chọn ngày dự kiến áp dụng.',
            'reason.required' => 'Vui lòng nêu rõ thành tích đóng góp & lý do đề xuất.',
            'reason.min' => 'Vui lòng mô tả thành tích/lý do tối thiểu 10 ký tự.',
        ]);

        $nextNum = HrProposal::withTrashed()->count() + 1;
        $code = 'TTNS-' . date('Y') . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        while (HrProposal::withTrashed()->where('proposal_code', $code)->exists()) {
            $nextNum++;
            $code = 'TTNS-' . date('Y') . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        }

        HrProposal::create([
            'proposal_code' => $code,
            'employee_id' => $employee->id,
            'proposal_type' => $validated['proposal_type'],
            'current_position' => $employee->position_title,
            'proposed_position' => $validated['proposed_position'] ?: $employee->position_title,
            'current_department_id' => $employee->department_id,
            'proposed_department_id' => $employee->department_id,
            'current_salary' => $employee->base_salary ?? 0,
            'proposed_salary' => $validated['proposed_salary'],
            'effective_date' => $validated['effective_date'],
            'reason' => $validated['reason'],
            'status' => 'pending_hr',
            'created_by' => Auth::id(),
        ]);

        ActivityLog::record(
            'Tờ trình Nhân sự',
            'Nhân viên tự gửi Đề xuất',
            'Nhân sự ' . $employee->full_name . ' đã gửi tờ trình [' . $code . '] (' . (HrProposal::TYPES[$validated['proposal_type']] ?? $validated['proposal_type']) . ').'
        );

        return redirect()
            ->route('client.portal')
            ->with('success', 'Đã gửi Tờ trình Đề xuất "' . $code . '" lên Phòng HCNS & Giám đốc xét duyệt!');
    }

    /**
     * Nhân viên tự trình Đơn đăng ký OT -> Chuyển thẳng sang hệ thống ký duyệt 2 cấp
     */
    public function storeOvertimeRequest(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'Tài khoản của bạn chưa liên kết Hồ sơ Nhân sự.');
        }

        $validated = $request->validate([
            'ot_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'ot_type' => ['required', 'string', 'max:100'],
            'reason' => ['required', 'string', 'max:1500'],
            'deliverable' => ['nullable', 'string', 'max:255'],
        ], [
            'ot_date.required' => 'Vui lòng chọn ngày đăng ký tăng ca.',
            'reason.required' => 'Vui lòng nhập nội dung công việc tăng ca.',
        ]);

        $start = Carbon::createFromFormat('H:i', substr($validated['start_time'], 0, 5));
        $end = Carbon::createFromFormat('H:i', substr($validated['end_time'], 0, 5));
        $minutes = $end->greaterThan($start) ? $start->diffInMinutes($end) : 60;
        $totalHours = max(0.5, round($minutes / 60, 1));

        $nextNumber = OvertimeRequest::withTrashed()->count() + 1;
        $code = 'OT-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        while (OvertimeRequest::withTrashed()->where('request_code', $code)->exists()) {
            $nextNumber++;
            $code = 'OT-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        OvertimeRequest::create([
            'request_code' => $code,
            'employee_id' => $employee->id,
            'ot_date' => $validated['ot_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'total_hours' => $totalHours,
            'ot_type' => $validated['ot_type'],
            'reason' => $validated['reason'],
            'deliverable' => $validated['deliverable'] ?: 'Hoàn thành hạng mục công việc được giao',
            'employee_signed_at' => now(),
            'manager_status' => 'pending',
            'manager_signer_name' => $employee->department->manager_name ?? 'Trưởng bộ phận',
            'hr_status' => 'pending',
            'hr_signer_name' => 'Trưởng phòng Hành chính - Nhân sự',
        ]);

        return redirect()
            ->route('client.portal')
            ->with('success', 'Đã trình Đơn đăng ký OT "' . $code . '" (' . $totalHours . ' giờ) tới Trưởng bộ phận và Phòng Hành chính!');
    }

    /**
     * Nhân viên xem Hợp đồng Lao động của chính mình (Chống IDOR & ẩn bản Nháp chưa gửi)
     */
    public function showContract(Contract $contract)
    {
        $employee = $this->currentEmployee();
        if (!$employee || $contract->employee_id !== $employee->id) {
            abort(403, 'Bạn chỉ có quyền xem Hợp đồng lao động của chính mình.');
        }

        if ($contract->status === 'draft') {
            abort(403, 'Hợp đồng này đang ở trạng thái Bản nháp do Phòng Hành chính soạn thảo, chưa gửi phát hành.');
        }

        $contract->load(['employee.department', 'documentTemplate', 'parentContract']);
        $company = CompanySetting::current();
        $legalDoc = $contract->resolvedLegalDocument($company);

        return view('client.portal.contract', compact('contract', 'company', 'legalDoc'));
    }

    /**
     * Nhân viên tự Ký điện tử (Bên B) vào Hợp đồng của chính mình -> Tự động chuyển Chờ Giám đốc ký (Bên A) & Khóa 100%
     */
    public function signContract(Request $request, Contract $contract)
    {
        $employee = $this->currentEmployee();
        if (!$employee || $contract->employee_id !== $employee->id) {
            abort(403, 'Bạn không có quyền ký hợp đồng này.');
        }

        if (!$contract->canEmployeeSign()) {
            return redirect()
                ->route('client.portal.contract', $contract->id)
                ->with('error', 'Hợp đồng này hiện không ở trạng thái chờ Bạn ký điện tử.');
        }

        $validated = $request->validate([
            'signature_data' => ['required', 'string'],
        ], [
            'signature_data.required' => 'Vui lòng vẽ chữ ký tay trước khi xác nhận.',
        ]);

        // Tự động chụp Snapshot pháp lý nếu hợp đồng cũ chưa có snapshot
        $snapshotPayload = [];
        if (Schema::hasColumn('contracts', 'clauses_snapshot') && empty($contract->clauses_snapshot)) {
            $tpl = $contract->documentTemplate ?: DocumentTemplate::defaultFor('contract');
            $snapshotPayload = [
                'document_template_id' => $tpl->exists ? $tpl->id : null,
                'legal_version' => $tpl->legal_version,
                'legal_basis_snapshot' => $tpl->legal_basis,
                'clauses_snapshot' => $tpl->clauses,
            ];
        }

        $contract->update(array_merge($snapshotPayload, [
            'employee_signature' => $validated['signature_data'],
            'employee_signed_at' => now(),
            'status' => 'pending_employer',
            'revision_note' => null,
        ]));

        ActivityLog::record(
            'Hợp đồng',
            'Nhân sự (Bên B) Ký điện tử',
            'Nhân sự ' . $employee->full_name . ' đã tự ký điện tử (Bên B) hợp đồng [' . $contract->contract_code . ']. Chuyển sang Chờ Giám đốc ký & đóng dấu Bên A.'
        );

        return redirect()
            ->route('client.portal.contract', $contract->id)
            ->with('success', 'Bạn đã ký điện tử (Bên B) thành công! Hợp đồng đã được khóa nội dung và chuyển lên Giám đốc (Bên A) ký số & đóng dấu.');
    }

    /**
     * Nhân sự (Bên B) báo sai thông tin / yêu cầu HCNS điều chỉnh trước khi ký
     */
    public function requestContractRevision(Request $request, Contract $contract)
    {
        $employee = $this->currentEmployee();
        if (!$employee || $contract->employee_id !== $employee->id) {
            abort(403, 'Bạn không có quyền thao tác trên hợp đồng này.');
        }

        if (!$contract->canEmployeeSign()) {
            return redirect()->back()->with('error', 'Chỉ có thể gửi yêu cầu điều chỉnh khi hợp đồng đang chờ bạn xem và ký.');
        }

        $validated = $request->validate([
            'revision_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'revision_note.required' => 'Vui lòng mô tả rõ thông tin cần điều chỉnh (VD: sai số CCCD, sai mức lương thỏa thuận...).',
            'revision_note.min' => 'Vui lòng mô tả cụ thể tối thiểu 5 ký tự.',
        ]);

        $contract->update([
            'status' => 'revision_requested',
            'revision_note' => $validated['revision_note'],
            'revision_requested_at' => now(),
        ]);

        ActivityLog::record(
            'Hợp đồng',
            'Nhân sự Yêu cầu điều chỉnh HĐ',
            'Nhân sự ' . $employee->full_name . ' báo sai hợp đồng [' . $contract->contract_code . ']: ' . $validated['revision_note']
        );

        return redirect()
            ->route('client.portal.contract', $contract->id)
            ->with('success', 'Đã gửi yêu cầu điều chỉnh tới Phòng Hành chính - Nhân sự! Khi HCNS sửa xong sẽ gửi lại để bạn kiểm tra và ký.');
    }

    /**
     * Trang Đặt lịch Phòng họp Nội bộ trên HR Workplace (Client)
     */
    public function meetingRooms(Request $request)
    {
        $selectedDate = $request->input('date', now()->toDateString());
        $employee = $this->currentEmployee();

        $rooms = MeetingRoom::where('is_active', true)
            ->orderBy('code')
            ->get();

        $dayBookings = RoomBooking::with(['room', 'user', 'employee'])
            ->whereDate('booking_date', $selectedDate)
            ->where('status', 'approved')
            ->orderBy('start_time')
            ->get();

        $myBookings = RoomBooking::with('room')
            ->where('user_id', Auth::id())
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->limit(15)
            ->get();

        return view('client.portal.rooms', compact(
            'employee',
            'selectedDate',
            'rooms',
            'dayBookings',
            'myBookings'
        ));
    }

    /**
     * Đặt Phòng họp với Thuật toán Chống Trùng Khung Giờ (Time Overlap Detection)
     */
    public function bookRoom(Request $request)
    {
        $validated = $request->validate([
            'meeting_room_id' => ['required', 'exists:meeting_rooms,id'],
            'title' => ['required', 'string', 'max:180'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'attendees_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'meeting_room_id.required' => 'Vui lòng chọn phòng họp.',
            'title.required' => 'Vui lòng nhập chủ đề cuộc họp.',
            'booking_date.after_or_equal' => 'Ngày đặt phòng phải từ hôm nay trở đi.',
            'end_time.after' => 'Giờ kết thúc phải lớn hơn giờ bắt đầu.',
        ]);

        $room = MeetingRoom::where('id', $validated['meeting_room_id'])
            ->where('is_active', true)
            ->first();

        if (!$room) {
            return back()->withInput()->with('error', 'Phòng họp bạn chọn hiện đang bảo trì hoặc không khả dụng.');
        }

        if ($validated['attendees_count'] > $room->capacity) {
            return back()->withInput()->with('error', 'Phòng "' . $room->name . '" chỉ có sức chứa tối đa ' . $room->capacity . ' người!');
        }

        // Thuật toán Chống trùng khung giờ (Interval Overlap Detection):
        // Hai khoảng thời gian [A_start, A_end] và [B_start, B_end] giao nhau <=> A_start < B_end AND A_end > B_start
        $startTimeFull = $validated['start_time'] . ':00';
        $endTimeFull = $validated['end_time'] . ':00';

        $conflict = RoomBooking::with(['user', 'employee'])
            ->where('meeting_room_id', $room->id)
            ->whereDate('booking_date', $validated['booking_date'])
            ->where('status', 'approved')
            ->where(function ($q) use ($startTimeFull, $endTimeFull) {
                $q->where('start_time', '<', $endTimeFull)
                  ->where('end_time', '>', $startTimeFull);
            })
            ->first();

        if ($conflict) {
            $holder = $conflict->employee->full_name ?? $conflict->user->name ?? 'nhân sự khác';
            return back()
                ->withInput()
                ->with('error', 'Trùng khung giờ! Phòng "' . $room->name . '" ngày ' . Carbon::parse($validated['booking_date'])->format('d/m/Y')
                    . ' đã được ' . $holder . ' đặt từ ' . substr($conflict->start_time, 0, 5) . ' đến ' . substr($conflict->end_time, 0, 5)
                    . ' ("' . $conflict->title . '"). Vui lòng chọn khung giờ khác!');
        }

        $employee = $this->currentEmployee();

        $booking = RoomBooking::create([
            'meeting_room_id' => $room->id,
            'user_id' => Auth::id(),
            'employee_id' => $employee?->id,
            'title' => $validated['title'],
            'booking_date' => $validated['booking_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'attendees_count' => $validated['attendees_count'],
            'status' => 'approved',
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::record(
            'Phòng họp',
            'Đặt Phòng họp',
            'Đặt phòng [' . $room->code . '] ' . $room->name . ' ngày ' . Carbon::parse($validated['booking_date'])->format('d/m/Y')
                . ' (' . $validated['start_time'] . ' - ' . $validated['end_time'] . ') cho cuộc họp: "' . $booking->title . '".'
        );

        return redirect()
            ->route('client.portal.rooms', ['date' => $validated['booking_date']])
            ->with('success', 'Đặt phòng "' . $room->name . '" (' . $validated['start_time'] . ' - ' . $validated['end_time'] . ') thành công!');
    }

    /**
     * Nhân viên tự hủy lịch đặt phòng của chính mình
     */
    public function cancelMyBooking(RoomBooking $booking)
    {
        if ($booking->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Bạn chỉ có thể hủy lịch họp do chính mình đặt.');
        }

        $booking->update(['status' => 'cancelled']);

        ActivityLog::record(
            'Phòng họp',
            'Tự hủy lịch Phòng họp',
            'Đã hủy lịch họp "' . $booking->title . '" tại ' . ($booking->room->name ?? 'Phòng họp') . '.'
        );

        return back()->with('success', 'Đã hủy lịch đặt phòng "' . $booking->title . '"!');
    }
}

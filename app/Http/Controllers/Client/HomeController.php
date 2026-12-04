<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\Attendance;
use App\Models\EmployeeComment;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    /**
     * Y1.2 - Trang chủ HR Workplace (Ưu tiên: Chấm công Real-time, Tác vụ OT/Nghỉ phép & Bảng tin Hoạt động Công ty)
     * Ứng dụng trực tiếp Query Builder (DB::table) theo yêu cầu đề bài
     */
    public function index(Request $request)
    {
        $selectedCategory = $request->query('chuyen-muc');

        // 1. Hoạt động & Thông báo Nổi bật / Ghim quan trọng (Query Builder)
        $featuredActivities = DB::table('announcements')
            ->leftJoin('users', 'announcements.author_id', '=', 'users.id')
            ->select('announcements.*', 'users.name as author_name')
            ->where('announcements.is_active', true)
            ->where('announcements.is_featured', true)
            ->whereNull('announcements.deleted_at')
            ->when($selectedCategory, fn ($q) => $q->where('announcements.category', $selectedCategory))
            ->orderByDesc('announcements.created_at')
            ->limit(2)
            ->get();

        // 2. Dòng thời gian Hoạt động & Thông báo Công ty mới nhất (Query Builder)
        $activities = DB::table('announcements')
            ->leftJoin('users', 'announcements.author_id', '=', 'users.id')
            ->select(
                'announcements.*',
                'users.name as author_name',
                DB::raw('(SELECT COUNT(*) FROM announcement_comments WHERE announcement_comments.announcement_id = announcements.id AND announcement_comments.deleted_at IS NULL) as comments_count')
            )
            ->where('announcements.is_active', true)
            ->whereNull('announcements.deleted_at')
            ->when($selectedCategory, fn ($q) => $q->where('announcements.category', $selectedCategory))
            ->orderByDesc('announcements.is_featured')
            ->orderByDesc('announcements.created_at')
            ->paginate(6)
            ->withQueryString();

        // 3. Dữ liệu Chấm công & Tác vụ tháng này của Nhân viên đang đăng nhập
        $todayAttendance = null;
        $monthlyWorkedDays = 0;
        $monthlyOtHours = 0;
        $pendingPersonalRequests = 0;

        if (Auth::check() && Auth::user()->employee_id) {
            $empId = Auth::user()->employee_id;

            $todayAttendance = Attendance::where('employee_id', $empId)
                ->whereDate('work_date', now()->toDateString())
                ->first();

            $monthlyWorkedDays = Attendance::where('employee_id', $empId)
                ->whereYear('work_date', now()->year)
                ->whereMonth('work_date', now()->month)
                ->whereIn('status', ['present', 'late'])
                ->count();

            $monthlyOtHours = (float) OvertimeRequest::where('employee_id', $empId)
                ->whereYear('ot_date', now()->year)
                ->whereMonth('ot_date', now()->month)
                ->where('manager_status', 'approved')
                ->where('hr_status', 'approved')
                ->sum('total_hours');

            $pendingPersonalRequests = LeaveRequest::where('employee_id', $empId)
                ->where('status', 'pending')
                ->count()
                + OvertimeRequest::where('employee_id', $empId)
                    ->where('hr_status', 'pending')
                    ->count();
        }

        return view('client.home', compact(
            'featuredActivities',
            'activities',
            'selectedCategory',
            'todayAttendance',
            'monthlyWorkedDays',
            'monthlyOtHours',
            'pendingPersonalRequests'
        ));
    }

    /**
     * Y1.2 - Chi tiết 1 Hoạt động / Thông báo Công ty (Tăng lượt xem + Bình luận tương tác)
     */
    public function showAnnouncement(string $slug)
    {
        $announcement = DB::table('announcements')
            ->leftJoin('users', 'announcements.author_id', '=', 'users.id')
            ->select('announcements.*', 'users.name as author_name')
            ->where('announcements.slug', $slug)
            ->where('announcements.is_active', true)
            ->whereNull('announcements.deleted_at')
            ->first();

        if (!$announcement) {
            abort(404, 'Không tìm thấy bài hoạt động / thông báo.');
        }

        DB::table('announcements')->where('id', $announcement->id)->increment('views');
        $announcement->views = ($announcement->views ?? 0) + 1;

        $comments = DB::table('announcement_comments')
            ->join('users', 'announcement_comments.user_id', '=', 'users.id')
            ->select('announcement_comments.*', 'users.name as user_name', 'users.role as user_role')
            ->where('announcement_comments.announcement_id', $announcement->id)
            ->whereNull('announcement_comments.deleted_at')
            ->orderByDesc('announcement_comments.created_at')
            ->get();

        $relatedActivities = DB::table('announcements')
            ->where('category', $announcement->category)
            ->where('id', '!=', $announcement->id)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        return view('client.announcement-detail', compact('announcement', 'comments', 'relatedActivities'));
    }

    /**
     * Gửi bình luận tương tác dưới bài Hoạt động Công ty (Chỉ khi đã đăng nhập)
     */
    public function storeAnnouncementComment(Request $request, string $slug)
    {
        $announcement = DB::table('announcements')
            ->where('slug', $slug)
            ->whereNull('deleted_at')
            ->first();

        if (!$announcement) {
            abort(404);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:1000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
            'content.min' => 'Nội dung bình luận tối thiểu 2 ký tự.',
        ]);

        AnnouncementComment::create([
            'announcement_id' => $announcement->id,
            'user_id' => Auth::id(),
            'content' => trim($validated['content']),
        ]);

        return redirect()
            ->route('client.announcement.show', $slug)
            ->with('success', 'Đã gửi bình luận thành công!');
    }

    /**
     * Y1.2 - Tìm kiếm Hoạt động Công ty (trong tiêu đề, tóm tắt, nội dung) bằng Query Builder
     */
    public function search(Request $request)
    {
        $keyword = trim((string) $request->query('q', ''));
        $activities = collect();

        if ($keyword !== '') {
            $activities = DB::table('announcements')
                ->leftJoin('users', 'announcements.author_id', '=', 'users.id')
                ->select('announcements.*', 'users.name as author_name')
                ->where('announcements.is_active', true)
                ->whereNull('announcements.deleted_at')
                ->where(function ($q) use ($keyword) {
                    $q->where('announcements.title', 'like', "%{$keyword}%")
                      ->orWhere('announcements.summary', 'like', "%{$keyword}%")
                      ->orWhere('announcements.content', 'like', "%{$keyword}%");
                })
                ->orderByDesc('announcements.created_at')
                ->paginate(8)
                ->withQueryString();
        }

        return view('client.search', compact('keyword', 'activities'));
    }

    /**
     * Giữ route Danh bạ theo Phòng ban & Chi tiết nhân sự (cho mục đích tra cứu nhanh khi cần)
     */
    public function byDepartment(string $slug)
    {
        $department = DB::table('departments')
            ->where('slug', $slug)
            ->whereNull('deleted_at')
            ->first();

        if (!$department) {
            abort(404, 'Không tìm thấy phòng ban yêu cầu.');
        }

        $employees = DB::table('employees')
            ->where('department_id', $department->id)
            ->whereNull('deleted_at')
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->paginate(9);

        return view('client.department', compact('department', 'employees'));
    }

    public function showEmployee(string $slug)
    {
        $employee = DB::table('employees')
            ->join('departments', 'employees.department_id', '=', 'departments.id')
            ->select(
                'employees.*',
                'departments.name as department_name',
                'departments.code as department_code',
                'departments.slug as department_slug',
                'departments.manager_name as department_manager'
            )
            ->where('employees.slug', $slug)
            ->whereNull('employees.deleted_at')
            ->first();

        if (!$employee) {
            abort(404, 'Không tìm thấy hồ sơ nhân sự.');
        }

        DB::table('employees')->where('id', $employee->id)->increment('views');
        $employee->views = ($employee->views ?? 0) + 1;

        $comments = DB::table('employee_comments')
            ->join('users', 'employee_comments.user_id', '=', 'users.id')
            ->select('employee_comments.*', 'users.name as user_name', 'users.role as user_role')
            ->where('employee_comments.employee_id', $employee->id)
            ->where('employee_comments.is_active', true)
            ->whereNull('employee_comments.deleted_at')
            ->orderByDesc('employee_comments.created_at')
            ->get();

        $colleagues = DB::table('employees')
            ->where('department_id', $employee->department_id)
            ->where('id', '!=', $employee->id)
            ->whereNull('deleted_at')
            ->limit(4)
            ->get();

        return view('client.employee-detail', compact('employee', 'comments', 'colleagues'));
    }

    public function storeComment(Request $request, string $slug)
    {
        $employee = DB::table('employees')->where('slug', $slug)->whereNull('deleted_at')->first();
        if (!$employee) {
            abort(404);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        EmployeeComment::create([
            'employee_id' => $employee->id,
            'user_id' => Auth::id(),
            'content' => trim($validated['content']),
            'is_active' => true,
        ]);

        return redirect()
            ->route('client.employee.show', $slug)
            ->with('success', 'Đã đăng nhận xét thành công!');
    }
}

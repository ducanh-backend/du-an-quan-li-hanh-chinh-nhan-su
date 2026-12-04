<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrApiController extends Controller
{
    /**
     * GET /api/announcements?category=...
     * Danh sách Hoạt động & Thông báo công ty theo chuyên mục
     */
    public function announcements(Request $request): JsonResponse
    {
        $query = Announcement::with('author:id,name')->where('is_active', true);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $items = $query->latest()->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách hoạt động công ty thành công.',
            'total' => $items->count(),
            'data' => $items,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/announcements/{id}
     * Chi tiết 1 bài Hoạt động & Thông báo công ty
     */
    public function announcementDetail(int $id): JsonResponse
    {
        $item = Announcement::with(['author:id,name', 'comments.user:id,name'])->find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy bài hoạt động với ID = ' . $id,
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết hoạt động công ty thành công.',
            'data' => $item,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
    /**
     * GET /api/departments
     * Trả về danh sách các Phòng ban đang hoạt động kèm số lượng nhân sự
     */
    public function departments(): JsonResponse
    {
        $departments = Department::withCount('employees')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách phòng ban thành công.',
            'total' => $departments->count(),
            'data' => $departments,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/departments/{id}/employees
     * Cung cấp dữ liệu danh sách Nhân sự theo Phòng ban (Tương ứng: Danh sách tin theo loại)
     */
    public function employeesByDepartment(int $id): JsonResponse
    {
        $department = Department::find($id);

        if (!$department) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy phòng ban với ID = ' . $id,
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $employees = Employee::where('department_id', $department->id)
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->get([
                'id',
                'department_id',
                'employee_code',
                'full_name',
                'slug',
                'avatar',
                'gender',
                'email',
                'phone',
                'position_title',
                'contract_type',
                'hire_date',
                'status',
                'is_featured',
                'views',
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách nhân sự theo phòng ban thành công.',
            'department' => [
                'id' => $department->id,
                'code' => $department->code,
                'name' => $department->name,
                'manager_name' => $department->manager_name,
            ],
            'total' => $employees->count(),
            'data' => $employees,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/employees/{id}
     * Cung cấp chi tiết 1 Hồ sơ Nhân sự (Tương ứng: Chi tiết 1 tin)
     */
    public function employeeDetail(int $id): JsonResponse
    {
        $employee = Employee::with([
            'department:id,code,name,manager_name,phone',
            'comments' => fn ($q) => $q->with('user:id,name')->where('is_active', true)->latest(),
        ])->find($id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy hồ sơ nhân sự với ID = ' . $id,
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết hồ sơ nhân sự thành công.',
            'data' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'full_name' => $employee->full_name,
                'slug' => $employee->slug,
                'avatar_url' => $employee->avatar ? asset($employee->avatar) : null,
                'gender' => $employee->gender,
                'date_of_birth' => optional($employee->date_of_birth)->format('Y-m-d'),
                'email' => $employee->email,
                'phone' => $employee->phone,
                'address' => $employee->address,
                'position_title' => $employee->position_title,
                'contract_type' => $employee->contract_type,
                'hire_date' => optional($employee->hire_date)->format('Y-m-d'),
                'status' => $employee->status,
                'status_label' => $employee->status_label,
                'is_featured' => $employee->is_featured,
                'views' => $employee->views,
                'notes' => $employee->notes,
                'department' => $employee->department,
                'comments' => $employee->comments,
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/employees/search?q=...
     * API tìm kiếm nhân sự nhanh theo từ khóa
     */
    public function searchEmployees(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('q', ''));

        $query = Employee::with('department:id,code,name');
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                  ->orWhere('employee_code', 'like', "%{$keyword}%")
                  ->orWhere('position_title', 'like', "%{$keyword}%")
                  ->orWhere('notes', 'like', "%{$keyword}%");
            });
        }

        $results = $query->latest()->limit(20)->get();

        return response()->json([
            'status' => true,
            'keyword' => $keyword,
            'total' => $results->count(),
            'data' => $results,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}

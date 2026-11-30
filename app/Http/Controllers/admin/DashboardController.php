<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;

class DashboardController extends Controller
{
    /**
     * Trang Tổng quan Quản trị Hành chính - Nhân sự
     */
    public function index()
    {
        $totalDepartments = Department::count();
        $activeDepartments = Department::where('is_active', true)->count();

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('status', 'active')->count();
        $probationEmployees = Employee::where('status', 'probation')->count();
        $onLeaveEmployees = Employee::where('status', 'on_leave')->count();
        $resignedEmployees = Employee::where('status', 'resigned')->count();

        $activeContractsCount = Contract::where('status', 'active')->count();
        $totalContractsCount = Contract::count();

        $pendingLeavesCount = LeaveRequest::where('status', 'pending')->count();
        $totalLeavesCount = LeaveRequest::count();

        // Danh sách phòng ban kèm số lượng nhân sự
        $departments = Department::withCount('employees')
            ->orderByDesc('employees_count')
            ->limit(6)
            ->get();

        // Dữ liệu biểu đồ cột: Tên phòng ban & Số nhân sự
        $chartDeptLabels = $departments->pluck('name')->values();
        $chartDeptValues = $departments->pluck('employees_count')->values();

        // Dữ liệu biểu đồ tròn: Số lượng nhân sự theo 4 trạng thái
        $chartStatusValues = [
            $activeEmployees,
            $probationEmployees,
            $onLeaveEmployees,
            $resignedEmployees,
        ];

        // Danh sách 6 nhân sự mới tiếp nhận gần nhất
        $recentEmployees = Employee::with('department')
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'totalDepartments',
            'activeDepartments',
            'totalEmployees',
            'activeEmployees',
            'probationEmployees',
            'onLeaveEmployees',
            'resignedEmployees',
            'activeContractsCount',
            'totalContractsCount',
            'pendingLeavesCount',
            'totalLeavesCount',
            'departments',
            'chartDeptLabels',
            'chartDeptValues',
            'chartStatusValues',
            'recentEmployees'
        ));
    }
}

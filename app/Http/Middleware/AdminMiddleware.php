<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Cho phép các vai trò quản trị & điều hành nội bộ (admin, hr_staff, manager) vào khu vực /admin.
     * Thẩm quyền chi tiết từng phân hệ được kiểm soát chặt bằng RoleMiddleware (role:...).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()
                ->route('login')
                ->with('error', 'Vui lòng đăng nhập để truy cập khu vực Quản trị Nội bộ.');
        }

        if (!Auth::user()->canAccessBackoffice()) {
            return redirect()
                ->route('client.home')
                ->with('error', 'Tài khoản Nhân viên của bạn chỉ sử dụng Cổng Nhân viên (HR Workplace), không có quyền truy cập khu vực Quản trị (/admin).');
        }

        return $next($request);
    }
}

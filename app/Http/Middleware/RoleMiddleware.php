<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Bảo vệ phân hệ theo Vai trò RBAC: VD middleware('role:admin,hr_staff')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        $user = Auth::user();
        if (!$user->hasAnyRole($roles)) {
            abort(403, 'Tài khoản của bạn (' . $user->role_label . ') không có thẩm quyền truy cập chức năng này.');
        }

        return $next($request);
    }
}

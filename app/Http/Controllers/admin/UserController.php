<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountActivationMail;
use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Danh sách Tài khoản Nội bộ (Admin + Nhân viên)
     */
    public function index(Request $request)
    {
        $query = User::with(['employee.department']);

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQ) use ($keyword) {
                      $empQ->where('employee_code', 'like', "%{$keyword}%")
                           ->orWhere('full_name', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $users = $query->latest()->paginate($perPage)->withQueryString();

        $adminCount = User::where('role', 'admin')->count();
        $employeeUserCount = User::where('role', 'employee')->count();

        return view('admin.users.index', compact('users', 'adminCount', 'employeeUserCount'));
    }

    /**
     * Form Cấp tài khoản nội bộ mới cho Nhân sự
     */
    public function create(Request $request)
    {
        // Lấy danh sách nhân sự chưa được cấp tài khoản đăng nhập
        $assignedEmployeeIds = User::whereNotNull('employee_id')->pluck('employee_id');
        $availableEmployees = Employee::with('department')
            ->whereNotIn('id', $assignedEmployeeIds)
            ->orderBy('full_name')
            ->get();

        $selectedEmployeeId = $request->query('employee_id');

        return view('admin.users.create', compact('availableEmployees', 'selectedEmployeeId'));
    }

    /**
     * Lưu Tài khoản mới (Kích hoạt ngay hoặc gửi Email kích hoạt thật tới hộp thư nhân sự)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['nullable', 'exists:employees,id', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'activation_mode' => ['required', Rule::in(['immediate', 'email'])],
        ], [
            'employee_id.unique' => 'Nhân sự này đã được cấp tài khoản đăng nhập rồi.',
            'name.required' => 'Vui lòng nhập họ và tên tài khoản.',
            'email.required' => 'Vui lòng nhập email đăng nhập.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã tồn tại trên hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu khởi tạo.',
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự.',
        ]);

        $sendActivationEmail = $validated['activation_mode'] === 'email';
        $token = $sendActivationEmail ? Str::random(64) : null;

        $user = User::create([
            'employee_id' => $validated['employee_id'] ?: null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => !$sendActivationEmail,
            'email_verified_at' => !$sendActivationEmail ? now() : null,
            'activation_token' => $token,
        ]);

        if ($sendActivationEmail) {
            $activationUrl = route('auth.activate', ['token' => $token]);
            try {
                Mail::to($user->email)->send(new AccountActivationMail($user, $activationUrl));
                $msg = 'Đã cấp tài khoản cho "' . $user->name . '" và gửi Email kích hoạt tới ' . $user->email . '!';
            } catch (\Throwable $e) {
                Log::warning('Lỗi gửi mail kích hoạt từ Admin: ' . $e->getMessage());
                $msg = 'Đã tạo tài khoản cho "' . $user->name . '", tuy nhiên gửi mail SMTP gặp lỗi (vui lòng kiểm tra cấu hình .env hoặc kích hoạt thủ công).';
            }
        } else {
            $msg = 'Đã cấp và kích hoạt ngay tài khoản "' . $user->email . '" thành công!';
        }

        ActivityLog::record(
            'Hệ thống',
            'Cấp Tài khoản Mới',
            'Đã cấp tài khoản ' . $user->email . ' (Vai trò: ' . $user->role . ', Chế độ: ' . ($sendActivationEmail ? 'Gửi Email kích hoạt' : 'Kích hoạt ngay') . ').'
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', $msg);
    }

    /**
     * Form cập nhật Tài khoản, Phân quyền & Đổi mật khẩu
     */
    public function edit(User $user)
    {
        $assignedEmployeeIds = User::whereNotNull('employee_id')
            ->where('id', '!=', $user->id)
            ->pluck('employee_id');

        $availableEmployees = Employee::with('department')
            ->whereNotIn('id', $assignedEmployeeIds)
            ->orderBy('full_name')
            ->get();

        return view('admin.users.edit', compact('user', 'availableEmployees'));
    }

    /**
     * Lưu cập nhật Tài khoản
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'employee_id' => [
                'nullable',
                'exists:employees,id',
                Rule::unique('users', 'employee_id')->ignore($user->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'employee_id.unique' => 'Nhân sự này đang gắn với một tài khoản khác.',
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'password.min' => 'Mật khẩu mới tối thiểu 6 ký tự.',
        ]);

        // Không cho phép Admin tự hạ quyền hoặc tự khóa tài khoản đang đăng nhập của chính mình
        if ($user->id === Auth::id()) {
            $validated['role'] = 'admin';
            $isActive = true;
        } else {
            $isActive = $request->boolean('is_active');
        }

        $updateData = [
            'employee_id' => $validated['employee_id'] ?: null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $isActive,
            'email_verified_at' => $isActive ? ($user->email_verified_at ?? now()) : $user->email_verified_at,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Đã cập nhật tài khoản "' . $user->email . '" thành công!');
    }

    /**
     * Khóa / Mở khóa nhanh tài khoản đăng nhập
     */
    public function toggleStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()
                ->back()
                ->with('error', 'Bạn không thể tự khóa tài khoản Quản trị viên đang đăng nhập!');
        }

        $newStatus = !$user->is_active;
        $user->update([
            'is_active' => $newStatus,
            'email_verified_at' => $newStatus ? ($user->email_verified_at ?? now()) : $user->email_verified_at,
            'activation_token' => $newStatus ? null : $user->activation_token,
        ]);

        $msg = $newStatus
            ? 'Đã mở khóa / kích hoạt tài khoản "' . $user->email . '"!'
            : 'Đã khóa tài khoản "' . $user->email . '" (không thể đăng nhập)!';

        ActivityLog::record(
            'Hệ thống',
            $newStatus ? 'Mở khóa Tài khoản' : 'Khóa Tài khoản',
            $msg
        );

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Xóa tài khoản
     */
    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Bạn không thể tự xóa tài khoản Quản trị viên đang đăng nhập!');
        }

        $email = $user->email;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Đã xóa tài khoản "' . $email . '" khỏi hệ thống!');
    }
}

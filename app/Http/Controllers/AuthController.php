<?php

namespace App\Http\Controllers;

use App\Mail\AccountActivationMail;
use App\Mail\ForgotPasswordMail;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Hiển thị form Đăng nhập
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->canAccessBackoffice()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('client.home');
        }

        return view('auth.login');
    }

    /**
     * Xử lý Đăng nhập bằng Email & Mật khẩu
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.']);
        }

        // Kiểm tra đã kích hoạt tài khoản qua Email chưa (Y2.2)
        if (!$user->is_active && !$user->email_verified_at) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Tài khoản của bạn chưa được kích hoạt! Vui lòng kiểm tra hộp thư Email để bấm liên kết kích hoạt tài khoản.');
        }

        // Kiểm tra tài khoản đã bị Admin khóa (VD: sau khi chấm dứt hợp đồng Offboarding)
        if (!$user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ Phòng Hành chính - Nhân sự để được hỗ trợ.');
        }

        // Tự động gắn employee_id nếu email tài khoản trùng với 1 Hồ sơ Nhân sự trong bảng employees
        if (!$user->employee_id) {
            $matchedEmployee = Employee::where('email', $user->email)->first();
            if ($matchedEmployee) {
                $user->update(['employee_id' => $matchedEmployee->id]);
            }
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->canAccessBackoffice()) {
            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', 'Đăng nhập thành công (' . $user->role_label . ')! Chào mừng ' . $user->name . '.');
        }

        return redirect()
            ->intended(route('client.home'))
            ->with('success', 'Đăng nhập thành công! Xin chào ' . $user->name . '.');
    }

    /**
     *  Hiển thị form Đăng ký tài khoản
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return redirect()->route('client.home');
        }

        return view('auth.register');
    }

    /**
     * Xử lý Đăng ký tài khoản & Gửi Email kích hoạt
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được đăng ký tài khoản trên hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        // Kiểm tra email có trùng với hồ sơ nhân viên nào trong công ty không để tự động liên kết
        $matchedEmployee = Employee::where('email', $validated['email'])->first();
        $token = Str::random(64);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'employee',
            'employee_id' => $matchedEmployee?->id,
            'activation_token' => $token,
            'is_active' => false,
        ]);

        $activationUrl = route('auth.activate', ['token' => $token]);

        // Gửi Email kích hoạt tài khoản (Y2.2)
        $mailSentViaSmtp = false;
        try {
            Mail::to($user->email)->send(new AccountActivationMail($user, $activationUrl));
            $mailSentViaSmtp = !in_array(config('mail.default'), ['log', 'array'], true);
        } catch (\Throwable $e) {
            Log::warning('Không gửi được mail SMTP kích hoạt tài khoản (chuyển sang chế độ xem nhanh Local): ' . $e->getMessage());
        }

        $redirect = redirect()->route('login');

        if ($mailSentViaSmtp) {
            return $redirect->with('success', 'Đăng ký thành công! Hệ thống đã gửi Email kích hoạt tới ' . $user->email . '. Vui lòng kiểm tra hộp thư để kích hoạt tài khoản trước khi đăng nhập.');
        }

        // Hỗ trợ test trực tiếp khi chạy Local (MAIL_MAILER=log hoặc chưa cấu hình SMTP)
        return $redirect
            ->with('success', 'Đăng ký thành công! Hệ thống đã xuất Email kích hoạt tài khoản (Chế độ Local Log).')
            ->with('local_mail_preview_url', $activationUrl)
            ->with('local_mail_preview_label', 'Mở liên kết Kích hoạt tài khoản (' . $user->email . ')');
    }

    /**
     * Kích hoạt tài khoản từ liên kết gửi trong Email
     */
    public function activate(string $token)
    {
        $user = User::where('activation_token', $token)->first();

        if (!$user) {
            return redirect()
                ->route('login')
                ->with('error', 'Liên kết kích hoạt không hợp lệ hoặc tài khoản đã được kích hoạt trước đó.');
        }

        $user->update([
            'is_active' => true,
            'email_verified_at' => now(),
            'activation_token' => null,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Kích hoạt tài khoản "' . $user->email . '" thành công! Bây giờ bạn có thể đăng nhập vào hệ thống.');
    }

   
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    /**
     *  Gửi Email chứa đường dẫn đặt lại mật khẩu
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email đã đăng ký.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.exists' => 'Không tìm thấy tài khoản nào gắn với địa chỉ email này.',
        ]);

        $user = User::where('email', $validated['email'])->first();
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        $mailSentViaSmtp = false;
        try {
            Mail::to($user->email)->send(new ForgotPasswordMail($user, $resetUrl));
            $mailSentViaSmtp = !in_array(config('mail.default'), ['log', 'array'], true);
        } catch (\Throwable $e) {
            Log::warning('Không gửi được mail SMTP đặt lại mật khẩu (chuyển sang chế độ xem nhanh Local): ' . $e->getMessage());
        }

        if ($mailSentViaSmtp) {
            return back()->with('success', 'Hệ thống đã gửi Email hướng dẫn đặt lại mật khẩu tới ' . $user->email . '. Vui lòng kiểm tra hộp thư!');
        }

        return back()
            ->with('success', 'Đã tạo yêu cầu khôi phục mật khẩu và ghi nhận Email (Chế độ Local Log).')
            ->with('local_mail_preview_url', $resetUrl)
            ->with('local_mail_preview_label', 'Bấm vào đây để mở trang Đặt lại mật khẩu mới');
    }

    
    public function showResetPasswordForm(Request $request, string $token)
    {
        $email = $request->query('email');

        return view('auth.reset-password', compact('token', 'email'));
    }

    
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.exists' => 'Địa chỉ email không tồn tại trên hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Mã xác thực đặt lại mật khẩu không hợp lệ.']);
        }

        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Liên kết đặt lại mật khẩu đã hết hạn (quá 60 phút). Vui lòng gửi yêu cầu mới.']);
        }

        $user = User::where('email', $validated['email'])->first();
        $user->update([
            'password' => $validated['password'],
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()
            ->route('login')
            ->with('success', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.');
    }

    
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('client.home')
            ->with('success', 'Bạn đã đăng xuất khỏi hệ thống an toàn.');
    }
}

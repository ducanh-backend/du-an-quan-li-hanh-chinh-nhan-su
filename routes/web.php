<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CompanySettingController;
use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DocumentTemplateController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\HrProposalController;
use App\Http\Controllers\Admin\MeetingRoomController;
use App\Http\Controllers\Admin\OvertimeRequestController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorContractController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\EmployeePortalController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\LeaveRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. PHẦN FRONTEND (Cổng Thông tin & HR Workplace dùng Blade & Query Builder)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('client.home');
Route::get('/hoat-dong/{slug}', [HomeController::class, 'showAnnouncement'])->name('client.announcement.show');
Route::post('/hoat-dong/{slug}/binh-luan', [HomeController::class, 'storeAnnouncementComment'])
    ->middleware('auth')
    ->name('client.announcement.comment');
Route::get('/phong-ban/{slug}', [HomeController::class, 'byDepartment'])->name('client.department');
Route::get('/nhan-su/{slug}', [HomeController::class, 'showEmployee'])->name('client.employee.show');
Route::get('/tim-kiem', [HomeController::class, 'search'])->name('client.search');

Route::post('/nhan-su/{slug}/binh-luan', [HomeController::class, 'storeComment'])
    ->middleware('auth')
    ->name('client.employee.comment');

/*
|--------------------------------------------------------------------------
| 2. CHỨC NĂNG USER & XÁC THỰC EMAIL (Đăng ký, Đăng nhập, Quên mật khẩu, Kích hoạt)
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/activate/{token}', [AuthController::class, 'activate'])->name('auth.activate');

Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| 3. CỔNG NHÂN VIÊN TỰ PHỤC VỤ (Employee Self-Service — Chính chủ Bên B)
|--------------------------------------------------------------------------
*/
Route::prefix('portal')->name('client.portal')->middleware('auth')->group(function () {
    Route::get('/', [EmployeePortalController::class, 'index']);
    Route::post('/check-in', [EmployeePortalController::class, 'checkIn'])->name('.check-in');
    Route::post('/check-out', [EmployeePortalController::class, 'checkOut'])->name('.check-out');
    Route::post('/leave-requests', [EmployeePortalController::class, 'storeLeaveRequest'])->name('.leave.store');
    Route::post('/overtime-requests', [EmployeePortalController::class, 'storeOvertimeRequest'])->name('.ot.store');
    Route::post('/hr-proposals', [EmployeePortalController::class, 'storeHrProposal'])->name('.proposal.store');

    // Hợp đồng Lao động của chính nhân sự (Bên B xem, ký điện tử hoặc báo sai điều chỉnh)
    Route::get('/contracts/{contract}', [EmployeePortalController::class, 'showContract'])->name('.contract');
    Route::post('/contracts/{contract}/sign', [EmployeePortalController::class, 'signContract'])->name('.contract.sign');
    Route::post('/contracts/{contract}/request-revision', [EmployeePortalController::class, 'requestContractRevision'])->name('.contract.revision');

    // Đặt lịch Phòng họp Nội bộ (Time Overlap Detection)
    Route::get('/phong-hop', [EmployeePortalController::class, 'meetingRooms'])->name('.rooms');
    Route::post('/phong-hop/dat-lich', [EmployeePortalController::class, 'bookRoom'])->name('.rooms.book');
    Route::patch('/phong-hop/{booking}/huy', [EmployeePortalController::class, 'cancelMyBooking'])->name('.rooms.cancel');
});

/*
|--------------------------------------------------------------------------
| 4. PHÂN HỆ QUẢN TRỊ HÀNH CHÍNH - NHÂN SỰ (Phân quyền 4 Vai trò RBAC)
|    - Nhóm A (admin, hr_staff, manager): Tổng quan, Đơn nghỉ phép, Đơn OT (manager bị cô lập phòng ban)
|    - Nhóm B (admin, hr_staff): Phòng ban, Hồ sơ NS, HĐ Lao động (HR), Chấm công, HĐ Hành chính, Tài sản, Phòng họp, Bản tin
|    - Nhóm C (CHỈ admin — Giám đốc / Đại diện Bên A): Ký Bên A, Duyệt HĐ giấy/NCC, Chấm dứt HĐ, Tài khoản, Mẫu Luật, Cấu hình, Audit Log
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {

    // NHÓM A: admin, hr_staff, manager
    Route::middleware('role:admin,hr_staff,manager')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Quản trị Đơn xin nghỉ phép & Công tác (manager chỉ duyệt phòng mình)
        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::get('/leave-requests/create', [LeaveRequestController::class, 'create'])->name('leave-requests.create');
        Route::post('/leave-requests', [LeaveRequestController::class, 'store'])->name('leave-requests.store');
        Route::get('/leave-requests/{leaveRequest}/edit', [LeaveRequestController::class, 'edit'])->name('leave-requests.edit');
        Route::put('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'update'])->name('leave-requests.update');
        Route::patch('/leave-requests/{leaveRequest}/status', [LeaveRequestController::class, 'updateStatus'])->name('leave-requests.update-status');
        Route::delete('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('leave-requests.destroy');

        // Quản lý Đơn Đăng ký Tăng ca / OT (manager chỉ duyệt Cấp 1 của phòng mình)
        Route::get('/overtime-requests', [OvertimeRequestController::class, 'index'])->name('overtime-requests.index');
        Route::get('/overtime-requests/create', [OvertimeRequestController::class, 'create'])->name('overtime-requests.create');
        Route::post('/overtime-requests', [OvertimeRequestController::class, 'store'])->name('overtime-requests.store');
        Route::get('/overtime-requests/{overtimeRequest}', [OvertimeRequestController::class, 'show'])->name('overtime-requests.show');
        Route::post('/overtime-requests/{overtimeRequest}/sign', [OvertimeRequestController::class, 'sign'])->name('overtime-requests.sign');
        Route::delete('/overtime-requests/{overtimeRequest}', [OvertimeRequestController::class, 'destroy'])->name('overtime-requests.destroy');

        // Tờ trình Đề xuất Lương, Bổ nhiệm & Chuyển chính thức (manager lập & xem phòng mình)
        Route::get('/hr-proposals', [HrProposalController::class, 'index'])->name('hr-proposals.index');
        Route::get('/hr-proposals/create', [HrProposalController::class, 'create'])->name('hr-proposals.create');
        Route::post('/hr-proposals', [HrProposalController::class, 'store'])->name('hr-proposals.store');
        Route::get('/hr-proposals/{hrProposal}', [HrProposalController::class, 'show'])->name('hr-proposals.show');
    });

    // NHÓM B: admin, hr_staff (Chặn tuyệt đối manager khỏi Hồ sơ Lương & Hợp đồng!)
    Route::middleware('role:admin,hr_staff')->group(function () {
        // Quản trị Phòng ban
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

        // Quản trị Hồ sơ Nhân sự
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        // PHÂN HỆ 1: HỢP ĐỒNG LAO ĐỘNG & PHỤ LỤC (HR Contracts — Ký bản giấy + Ký điện tử)
        Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
        Route::get('/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
        Route::post('/contracts', [ContractController::class, 'store'])->name('contracts.store');
        Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
        Route::get('/contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
        Route::put('/contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
        Route::post('/contracts/{contract}/send', [ContractController::class, 'sendForSignature'])->name('contracts.send');
        Route::post('/contracts/{contract}/confirm-paper-signed', [ContractController::class, 'confirmPaperSigned'])->name('contracts.confirm-paper-signed');
        Route::post('/contracts/{contract}/sync-template', [ContractController::class, 'syncTemplate'])->name('contracts.sync-template');
        Route::delete('/contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');

        // Cấp 1 — Phòng HCNS thẩm định Tờ trình Đề xuất Lương / Bổ nhiệm
        Route::post('/hr-proposals/{hrProposal}/hr-review', [HrProposalController::class, 'hrReview'])->name('hr-proposals.hr-review');
        Route::delete('/hr-proposals/{hrProposal}', [HrProposalController::class, 'destroy'])->name('hr-proposals.destroy');

        // Bảng theo dõi Chấm công & Xuất Excel (.xlsx)
        Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
        Route::get('/attendances/export', [AttendanceController::class, 'exportExcel'])->name('attendances.export');
        Route::get('/attendances/create', [AttendanceController::class, 'create'])->name('attendances.create');
        Route::post('/attendances', [AttendanceController::class, 'store'])->name('attendances.store');
        Route::delete('/attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('attendances.destroy');

        // PHÂN HỆ 2: HỢP ĐỒNG HÀNH CHÍNH & NHÀ CUNG CẤP (Admin / Vendor Contracts)
        Route::get('/vendor-contracts', [VendorContractController::class, 'index'])->name('vendor-contracts.index');
        Route::get('/vendor-contracts/create', [VendorContractController::class, 'create'])->name('vendor-contracts.create');
        Route::post('/vendor-contracts', [VendorContractController::class, 'store'])->name('vendor-contracts.store');
        Route::get('/vendor-contracts/{vendorContract}', [VendorContractController::class, 'show'])->name('vendor-contracts.show');
        Route::get('/vendor-contracts/{vendorContract}/edit', [VendorContractController::class, 'edit'])->name('vendor-contracts.edit');
        Route::put('/vendor-contracts/{vendorContract}', [VendorContractController::class, 'update'])->name('vendor-contracts.update');
        Route::post('/vendor-contracts/{vendorContract}/submit', [VendorContractController::class, 'submit'])->name('vendor-contracts.submit');
        Route::delete('/vendor-contracts/{vendorContract}', [VendorContractController::class, 'destroy'])->name('vendor-contracts.destroy');

        // Quản lý Tài sản & Thiết bị Văn phòng
        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
        Route::patch('/assets/{asset}/assign', [AssetController::class, 'assign'])->name('assets.assign');
        Route::patch('/assets/{asset}/return', [AssetController::class, 'returnAsset'])->name('assets.return');
        Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');

        // Quản lý Phòng họp & Điều phối Lịch họp
        Route::get('/meeting-rooms', [MeetingRoomController::class, 'index'])->name('meeting-rooms.index');
        Route::get('/meeting-rooms/create', [MeetingRoomController::class, 'create'])->name('meeting-rooms.create');
        Route::post('/meeting-rooms', [MeetingRoomController::class, 'store'])->name('meeting-rooms.store');
        Route::get('/meeting-rooms/{meetingRoom}/edit', [MeetingRoomController::class, 'edit'])->name('meeting-rooms.edit');
        Route::put('/meeting-rooms/{meetingRoom}', [MeetingRoomController::class, 'update'])->name('meeting-rooms.update');
        Route::delete('/meeting-rooms/{meetingRoom}', [MeetingRoomController::class, 'destroy'])->name('meeting-rooms.destroy');
        Route::patch('/meeting-rooms/bookings/{booking}/cancel', [MeetingRoomController::class, 'cancelBooking'])->name('meeting-rooms.bookings.cancel');

        // Quản lý Hoạt động & Thông báo Công ty
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // NHÓM C: CHỈ GIÁM ĐỐC / ĐẠI DIỆN PHÁP LUẬT BÊN A (role:admin)
    Route::middleware('role:admin')->group(function () {
        // Thẩm quyền ký số Bên A, duyệt hiệu lực bản giấy & Chấm dứt HĐ Lao động
        Route::post('/contracts/{contract}/sign', [ContractController::class, 'sign'])->name('contracts.sign');
        Route::post('/contracts/{contract}/approve-paper', [ContractController::class, 'approvePaperContract'])->name('contracts.approve-paper');
        Route::patch('/contracts/{contract}/terminate', [ContractController::class, 'terminate'])->name('contracts.terminate');

        // Cấp 2 — Giám đốc phê duyệt & chốt mức lương trên Tờ trình Đề xuất Nhân sự
        Route::post('/hr-proposals/{hrProposal}/director-decision', [HrProposalController::class, 'directorDecision'])->name('hr-proposals.director-decision');

        // Thẩm quyền phê duyệt & thanh lý Hợp đồng Hành chính / Nhà cung cấp
        Route::post('/vendor-contracts/{vendorContract}/approve', [VendorContractController::class, 'approve'])->name('vendor-contracts.approve');
        Route::post('/vendor-contracts/{vendorContract}/reject', [VendorContractController::class, 'reject'])->name('vendor-contracts.reject');
        Route::patch('/vendor-contracts/{vendorContract}/terminate', [VendorContractController::class, 'terminate'])->name('vendor-contracts.terminate');

        // Quản lý Tài khoản & Phân quyền 4 cấp
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Cấu hình Thông tin Pháp nhân Doanh nghiệp (Bên A)
        Route::get('/settings', [CompanySettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [CompanySettingController::class, 'update'])->name('settings.update');

        // Quản lý Mẫu Hợp đồng & Phiên bản Luật Lao động theo năm
        Route::get('/document-templates', [DocumentTemplateController::class, 'index'])->name('document-templates.index');
        Route::get('/document-templates/create', [DocumentTemplateController::class, 'create'])->name('document-templates.create');
        Route::post('/document-templates', [DocumentTemplateController::class, 'store'])->name('document-templates.store');
        Route::get('/document-templates/{documentTemplate}/edit', [DocumentTemplateController::class, 'edit'])->name('document-templates.edit');
        Route::put('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'update'])->name('document-templates.update');
        Route::post('/document-templates/{documentTemplate}/duplicate', [DocumentTemplateController::class, 'duplicate'])->name('document-templates.duplicate');
        Route::patch('/document-templates/{documentTemplate}/set-default', [DocumentTemplateController::class, 'setDefault'])->name('document-templates.set-default');
        Route::delete('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'destroy'])->name('document-templates.destroy');

        // Nhật ký Hoạt động Hệ thống (Audit Trail)
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});

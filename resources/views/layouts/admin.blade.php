<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quản trị Nhân sự')</title>
    <!-- Google Fonts & Bootstrap 5.3 + Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- CSS tách riêng trong thư mục css -->
    <link href="{{ asset('css/admin.css') }}?v=7" rel="stylesheet">
</head>

<body class="erp-body">
    @php
        $currentUser = Auth::user();
        $isDirector = $currentUser && $currentUser->isAdmin();
        $canManageHr = $currentUser && $currentUser->canManageHr();

        $isDeptRoute = request()->routeIs('admin.departments.*');
        $isEmpRoute = request()->routeIs('admin.employees.*');
        $isContractRoute = request()->routeIs('admin.contracts.*');
        $isVendorContractRoute = request()->routeIs('admin.vendor-contracts.*');
        $isLeaveRoute = request()->routeIs('admin.leave-requests.*');
        $isOtRoute = request()->routeIs('admin.overtime-requests.*');
        $isProposalRoute = request()->routeIs('admin.hr-proposals.*');
        $isRequestsHubRoute = $isLeaveRoute || $isOtRoute || $isProposalRoute;
        $isAttendanceRoute = request()->routeIs('admin.attendances.*');
        $isAssetRoute = request()->routeIs('admin.assets.*');
        $isMeetingRoomRoute = request()->routeIs('admin.meeting-rooms.*');
        $isAnnouncementRoute = request()->routeIs('admin.announcements.*');
        $isUserRoute = request()->routeIs('admin.users.*');
        $isTemplateRoute = request()->routeIs('admin.document-templates.*');
        $isSettingRoute = request()->routeIs('admin.settings.*');
        $isAuditRoute = request()->routeIs('admin.activity-logs.*');

        $pendingLeaveQuery = \App\Models\LeaveRequest::where('status', 'pending');
        if ($currentUser && $currentUser->isManager()) {
            $mgrDeptId = $currentUser->employee?->department_id ?: -1;
            $pendingLeaveQuery->whereHas('employee', fn ($q) => $q->where('department_id', $mgrDeptId));
        }
        $pendingBadgeCount = $pendingLeaveQuery->count();
    @endphp

    
    <aside class="erp-sidebar">
        <div class="d-flex flex-column flex-grow-1 overflow-hidden">
            
            <div class="erp-sidebar-header">
                <a href="{{ route('admin.dashboard') }}" class="erp-brand">
                    <div class="erp-brand-logo">
                        <i class="bi bi-layers-half"></i>
                    </div>
                    <div class="erp-brand-text">
                        <span class="erp-brand-title">HR</span>
                        <span class="erp-brand-subtitle">Hành chính - Nhân sự</span>
                    </div>
                </a>
                <button type="button" id="erpSidebarToggle" class="erp-sidebar-toggle" title="Thu gọn / Mở rộng menu">
                    <i class="bi bi-chevron-double-left"></i>
                </button>
            </div>

            <!-- Danh sách Menu Chia 3 Khối Chuẩn Doanh Nghiệp (HR - ADMIN - SYSTEM) -->
            <div class="erp-nav-container">
                <div class="erp-nav-section-title">Quản trị Nhân sự (HR)</div>

                <!-- 1. Tổng quan -->
                <div class="erp-nav-group">
                    <a href="{{ route('admin.dashboard') }}"
                        class="erp-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="erp-nav-label">
                            <i class="bi bi-house-door-fill erp-nav-icon"></i>
                            <span class="erp-nav-text">Tổng quan</span>
                        </span>
                    </a>
                </div>

                @if($canManageHr)
                    <!-- 2. Quản trị Phòng ban -->
                    <div class="erp-nav-group {{ $isDeptRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isDeptRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-diagram-3-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Quản trị Phòng ban</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.departments.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.departments.index') ? 'active' : '' }}">
                                    <span>Danh sách phòng ban</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.departments.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.departments.create') ? 'active' : '' }}">
                                    <span>Thêm phòng ban mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 3. Quản lý Hồ sơ Nhân sự -->
                    <div class="erp-nav-group {{ $isEmpRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isEmpRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-people-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Quản lý Hồ sơ Nhân sự</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.employees.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.employees.index') && !request('status') ? 'active' : '' }}">
                                    <span>Danh sách nhân sự</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.employees.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.employees.create') ? 'active' : '' }}">
                                    <span>Tiếp nhận hồ sơ mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 4. Hợp đồng Lao động & Phụ lục (HR Contracts) -->
                    <div class="erp-nav-group {{ $isContractRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isContractRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-file-earmark-text-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Hợp đồng Lao động (HR)</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.contracts.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.contracts.index') ? 'active' : '' }}">
                                    <span>Danh sách HĐ & Phụ lục</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.contracts.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.contracts.create') ? 'active' : '' }}">
                                    <span>Soạn hợp đồng mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <!-- 5. TRUNG TÂM TỜ TRÌNH & ĐỀ XUẤT (Gộp gọn 3 nhánh: Nghỉ phép/Nghỉ buổi • OT • Đề xuất Lương/Bổ nhiệm) -->
                <div class="erp-nav-group {{ $isRequestsHubRoute ? 'open' : '' }}">
                    <button type="button" class="erp-nav-parent {{ $isRequestsHubRoute ? 'active' : '' }}">
                        <span class="erp-nav-label">
                            <i class="bi bi-inboxes-fill erp-nav-icon"></i>
                            <span class="erp-nav-text">Tờ trình & Đề xuất</span>
                        </span>
                        <i class="bi bi-chevron-down erp-nav-arrow"></i>
                    </button>
                    <ul class="erp-submenu">
                        <li>
                            <a href="{{ route('admin.leave-requests.index') }}"
                                class="erp-submenu-link {{ $isLeaveRoute ? 'active' : '' }}">
                                <span>Nghỉ phép / Nghỉ buổi ({{ $pendingBadgeCount }})</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.overtime-requests.index') }}"
                                class="erp-submenu-link {{ $isOtRoute ? 'active' : '' }}">
                                <span>Làm thêm giờ (OT)</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.hr-proposals.index') }}"
                                class="erp-submenu-link {{ $isProposalRoute ? 'active' : '' }}">
                                <span>Đề xuất Lương & Bổ nhiệm</span>
                            </a>
                        </li>
                    </ul>
                </div>

                @if($canManageHr)
                    <!-- 7. Theo dõi Bảng Chấm công -->
                    <div class="erp-nav-group {{ $isAttendanceRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isAttendanceRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-clock-history erp-nav-icon"></i>
                                <span class="erp-nav-text">Theo dõi Chấm công</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.attendances.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.attendances.index') ? 'active' : '' }}">
                                    <span>Bảng công hàng ngày</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.attendances.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.attendances.create') ? 'active' : '' }}">
                                    <span>Bổ sung / Điều chỉnh công</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- KHỐI 2: HÀNH CHÍNH VĂN PHÒNG (ADMINISTRATION) -->
                    <div class="erp-nav-section-title">Hành chính Văn phòng</div>

                    <!-- 8. Hợp đồng Hành chính & Nhà cung cấp (Admin Contracts) -->
                    <div class="erp-nav-group {{ $isVendorContractRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isVendorContractRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-building-check erp-nav-icon"></i>
                                <span class="erp-nav-text">Hợp đồng Hành chính</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.vendor-contracts.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.vendor-contracts.index') ? 'active' : '' }}">
                                    <span>Danh sách HĐ Nhà cung cấp</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.vendor-contracts.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.vendor-contracts.create') ? 'active' : '' }}">
                                    <span>Lập HĐ Hành chính mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 9. Quản lý Tài sản & Thiết bị -->
                    <div class="erp-nav-group {{ $isAssetRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isAssetRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-laptop-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Tài sản & Thiết bị</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.assets.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.assets.index') ? 'active' : '' }}">
                                    <span>Kho & Cấp phát thiết bị</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.assets.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.assets.create') ? 'active' : '' }}">
                                    <span>Nhập thiết bị mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 10. Quản lý Phòng họp & Đặt lịch -->
                    <div class="erp-nav-group {{ $isMeetingRoomRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isMeetingRoomRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-door-open-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Phòng họp & Đặt lịch</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.meeting-rooms.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.meeting-rooms.index') ? 'active' : '' }}">
                                    <span>Danh mục & Lịch phòng họp</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.meeting-rooms.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.meeting-rooms.create') ? 'active' : '' }}">
                                    <span>Thêm phòng họp mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 11. Quản lý Hoạt động & Thông báo Công ty -->
                    <div class="erp-nav-group {{ $isAnnouncementRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isAnnouncementRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-megaphone-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Hoạt động & Thông báo</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.announcements.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.announcements.index') ? 'active' : '' }}">
                                    <span>Danh sách bản tin</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.announcements.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.announcements.create') ? 'active' : '' }}">
                                    <span>Đăng hoạt động mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                @if($isDirector)
                    <!-- KHỐI 3: HỆ THỐNG & BẢO MẬT (CHỈ GIÁM ĐỐC / admin) -->
                    <div class="erp-nav-section-title">Hệ thống & Bảo mật</div>

                    <!-- 12. Quản lý Tài khoản & Phân quyền -->
                    <div class="erp-nav-group {{ $isUserRoute ? 'open' : '' }}">
                        <button type="button" class="erp-nav-parent {{ $isUserRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-person-lock erp-nav-icon"></i>
                                <span class="erp-nav-text">Quản lý Tài khoản</span>
                            </span>
                            <i class="bi bi-chevron-down erp-nav-arrow"></i>
                        </button>
                        <ul class="erp-submenu">
                            <li>
                                <a href="{{ route('admin.users.index') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                                    <span>Danh sách tài khoản</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.users.create') }}"
                                    class="erp-submenu-link {{ request()->routeIs('admin.users.create') ? 'active' : '' }}">
                                    <span>Cấp tài khoản mới</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- 13. Mẫu Hợp đồng & Luật Lao động -->
                    <div class="erp-nav-group">
                        <a href="{{ route('admin.document-templates.index') }}"
                            class="erp-nav-item {{ $isTemplateRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-journal-bookmark-fill erp-nav-icon"></i>
                                <span class="erp-nav-text">Mẫu Hợp đồng & Luật</span>
                            </span>
                        </a>
                    </div>

                    <!-- 14. Cấu hình Doanh nghiệp (Bên A) -->
                    <div class="erp-nav-group">
                        <a href="{{ route('admin.settings.edit') }}"
                            class="erp-nav-item {{ $isSettingRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-building-gear erp-nav-icon"></i>
                                <span class="erp-nav-text">Cấu hình Doanh nghiệp</span>
                            </span>
                        </a>
                    </div>

                    <!-- 15. Nhật ký Hoạt động (Audit Log) -->
                    <div class="erp-nav-group">
                        <a href="{{ route('admin.activity-logs.index') }}"
                            class="erp-nav-item {{ $isAuditRoute ? 'active' : '' }}">
                            <span class="erp-nav-label">
                                <i class="bi bi-shield-check erp-nav-icon"></i>
                                <span class="erp-nav-text">Nhật ký Hoạt động</span>
                            </span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Footer Version góc dưới trái -->
        <div class="erp-sidebar-footer">
            <span class="erp-version-full">Version: prod-208</span>
        </div>
    </aside>

    <!-- KHUNG NỘI DUNG CHÍNH BÊN PHẢI -->
    <div class="erp-main">
        <!-- Topbar Breadcrumb + Avatar (Đã bỏ nút chuông 99+) -->
        <header class="erp-topbar">
            <ul class="erp-breadcrumb">
                <li>
                    <a href="{{ route('admin.dashboard') }}"><i class="bi bi-house-door-fill"></i></a>
                </li>
                <li>/</li>
                <li><a href="{{ route('admin.dashboard') }}">Hành Chính - Nhân Sự</a></li>
                @hasSection('breadcrumb_parent')
                    <li>/</li>
                    <li>@yield('breadcrumb_parent')</li>
                @endif
                <li>/</li>
                <li class="active">@yield('breadcrumb_current', 'Tổng quan hệ thống')</li>
            </ul>

            <div class="erp-topbar-actions">
                <a href="{{ route('client.home') }}" class="erp-btn-detail" title="Xem giao diện Cổng Nhân viên (FrontEnd)">
                    <i class="bi bi-globe2 me-1"></i> Cổng Nhân viên
                </a>
                <div class="dropdown">
                    <button type="button" class="btn btn-link text-decoration-none p-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="small text-dark fw-semibold d-none d-md-inline">{{ Auth::user()->name ?? 'Quản trị viên HCNS' }}</span>
                        <span class="erp-user-avatar">
                            {{ mb_strtoupper(mb_substr(Auth::user()->name ?? 'A', 0, 1)) }}
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small text-dark">{{ Auth::user()->name ?? 'Admin' }}</div>
                            <div class="small text-muted">{{ Auth::user()->email ?? 'admin@hr.vn' }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2" href="{{ route('client.home') }}">
                                <i class="bi bi-house-door text-primary me-2"></i>Trang chủ FrontEnd (Y1)
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item small py-2 text-danger fw-semibold">
                                    <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Nội dung trang -->
        <main class="erp-content-container">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3 erp-auto-dismiss"
                    role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-start py-2 px-3 mb-3 border-warning"
                    role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2 mt-1"></i>
                    <div class="fw-medium">{{ session('warning') }}</div>
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3"
                    role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Thư viện Bootstrap JS, Chart.js & File JS riêng -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/admin.js') }}?v=6"></script>
</body>

</html>
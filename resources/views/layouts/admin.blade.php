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
    <link href="{{ asset('css/admin.css') }}?v=3" rel="stylesheet">
</head>

<body class="erp-body">
    @php
        $isDeptRoute = request()->routeIs('admin.departments.*');
        $isEmpRoute = request()->routeIs('admin.employees.*');
        $isContractRoute = request()->routeIs('admin.contracts.*');
        $isLeaveRoute = request()->routeIs('admin.leave-requests.*');
        $isOtRoute = request()->routeIs('admin.overtime-requests.*');
        $isAttendanceRoute = request()->routeIs('admin.attendances.*');
        $pendingBadgeCount = \App\Models\LeaveRequest::where('status', 'pending')->count();
    @endphp

    
    <aside class="erp-sidebar">
        <div>
            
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

            <!-- Danh sách Menu Đa cấp Cấp 1 rõ ràng -->
            <div class="erp-nav-container">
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

                <!-- 4. Quản lý Hợp đồng Lao động -->
                <div class="erp-nav-group {{ $isContractRoute ? 'open' : '' }}">
                    <button type="button" class="erp-nav-parent {{ $isContractRoute ? 'active' : '' }}">
                        <span class="erp-nav-label">
                            <i class="bi bi-file-earmark-text-fill erp-nav-icon"></i>
                            <span class="erp-nav-text">Quản lý Hợp đồng</span>
                        </span>
                        <i class="bi bi-chevron-down erp-nav-arrow"></i>
                    </button>
                    <ul class="erp-submenu">
                        <li>
                            <a href="{{ route('admin.contracts.index') }}"
                                class="erp-submenu-link {{ request()->routeIs('admin.contracts.index') ? 'active' : '' }}">
                                <span>Danh sách hợp đồng</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.contracts.create') }}"
                                class="erp-submenu-link {{ request()->routeIs('admin.contracts.create') ? 'active' : '' }}">
                                <span>Ký hợp đồng mới</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- 5. Quản lý Đơn nghỉ phép -->
                <div class="erp-nav-group {{ $isLeaveRoute ? 'open' : '' }}">
                    <button type="button" class="erp-nav-parent {{ $isLeaveRoute ? 'active' : '' }}">
                        <span class="erp-nav-label">
                            <i class="bi bi-calendar2-check-fill erp-nav-icon"></i>
                            <span class="erp-nav-text">Quản lý Đơn nghỉ phép</span>
                        </span>
                        <i class="bi bi-chevron-down erp-nav-arrow"></i>
                    </button>
                    <ul class="erp-submenu">
                        <li>
                            <a href="{{ route('admin.leave-requests.index') }}"
                                class="erp-submenu-link {{ request()->routeIs('admin.leave-requests.index') && !request('status') ? 'active' : '' }}">
                                <span>Danh sách đơn nghỉ phép</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}"
                                class="erp-submenu-link {{ request()->routeIs('admin.leave-requests.index') && request('status') === 'pending' ? 'active' : '' }}">
                                <span>Đơn chờ duyệt ({{ $pendingBadgeCount }})</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.leave-requests.create') }}"
                                class="erp-submenu-link {{ request()->routeIs('admin.leave-requests.create') ? 'active' : '' }}">
                                <span>Lập đơn nghỉ phép</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- 6. Quản lý Đơn tăng ca / OT Điện tử -->
                <div class="erp-nav-group {{ $isOtRoute ? 'open' : '' }}">
                    <button type="button" class="erp-nav-parent {{ $isOtRoute ? 'active' : '' }}">
                        <span class="erp-nav-label">
                            <i class="bi bi-stopwatch-fill erp-nav-icon"></i>
                            <span class="erp-nav-text">Quản lý Đơn tăng ca (OT)</span>
                        </span>
                        <i class="bi bi-chevron-down erp-nav-arrow"></i>
                    </button>
                    <ul class="erp-submenu">
                        <li>
                            <a href="{{ route('admin.overtime-requests.index') }}" class="erp-submenu-link {{ request()->routeIs('admin.overtime-requests.index') ? 'active' : '' }}">
                                <span>Danh sách tờ trình OT</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.overtime-requests.create') }}" class="erp-submenu-link {{ request()->routeIs('admin.overtime-requests.create') ? 'active' : '' }}">
                                <span>Trình đơn đăng ký OT</span>
                            </a>
                        </li>
                    </ul>
                </div>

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
                <span class="small text-muted fw-medium d-none d-md-inline">Quản trị viên Phòng Hành chính</span>
                <a href="{{ route('admin.dashboard') }}" class="erp-user-avatar" title="Quản trị viên Phòng Hành chính">
                    A
                </a>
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
    <script src="{{ asset('js/admin.js') }}?v=3"></script>
</body>

</html>
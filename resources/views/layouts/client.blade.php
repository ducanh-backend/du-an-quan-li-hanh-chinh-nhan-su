<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HR Workplace') - Cổng Nhân sự Nội bộ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=7" rel="stylesheet">
    <link href="{{ asset('css/client.css') }}?v=2" rel="stylesheet">
</head>
<body class="wp-body">
    @php
        $wpCategories = \App\Models\Announcement::CATEGORIES;
        $asideTopActivities = \Illuminate\Support\Facades\DB::table('announcements')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderByDesc('views')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $asideFeaturedStaff = \Illuminate\Support\Facades\DB::table('employees')
            ->join('departments', 'employees.department_id', '=', 'departments.id')
            ->select('employees.full_name', 'employees.slug', 'employees.position_title', 'employees.avatar', 'departments.name as dept_name')
            ->where('employees.is_featured', true)
            ->whereNull('employees.deleted_at')
            ->limit(4)
            ->get();
    @endphp

    <!-- HEADER TRẮNG HIỆN ĐẠI (MODERN WORKPLACE) -->
    <header class="wp-header erp-no-print">
        <div class="container">
            <div class="wp-navbar-inner">
                <!-- Logo -->
                <a href="{{ route('client.home') }}" class="wp-brand">
                    <div class="wp-brand-logo">
                        <i class="bi bi-layers-half"></i>
                    </div>
                    <div>
                        <div class="wp-brand-title">HR Workplace</div>
                        <div class="wp-brand-sub">Cổng Làm việc Nội bộ</div>
                    </div>
                </a>

                <!-- Menu Tác vụ Chính (Ưu tiên: Hoạt động Công ty, Chấm công, Đơn OT & Nghỉ phép, Hợp đồng) -->
                <nav class="d-none d-lg-block">
                    <ul class="wp-nav-pills">
                        <li>
                            <a href="{{ route('client.home') }}" class="wp-nav-link {{ request()->routeIs('client.home', 'client.announcement.*') ? 'active' : '' }}">
                                <i class="bi bi-newspaper"></i> Hoạt động Công ty
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('client.portal') }}#cham-cong" class="wp-nav-link {{ request()->routeIs('client.portal') ? 'active' : '' }}">
                                <i class="bi bi-fingerprint"></i> Chấm công
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('client.portal') }}#don-ot-nghi-phep" class="wp-nav-link">
                                <i class="bi bi-inboxes"></i> Tờ trình & Đề xuất
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('client.portal.rooms') }}" class="wp-nav-link {{ request()->routeIs('client.portal.rooms*') ? 'active' : '' }}">
                                <i class="bi bi-door-open"></i> Đặt Phòng họp
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('client.portal') }}#hop-dong-cua-toi" class="wp-nav-link {{ request()->routeIs('client.portal.contract*') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-check"></i> Hợp đồng
                            </a>
                        </li>
                    </ul>
                </nav>

                <!-- Thanh Tìm kiếm + Khu vực Tài khoản -->
                <div class="d-flex align-items-center gap-2">
                    <form action="{{ route('client.search') }}" method="GET" class="wp-search-box d-none d-md-block">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm hoạt động, thông báo...">
                    </form>

                    @auth
                        @if(Auth::user()->canAccessBackoffice())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-primary fw-semibold rounded-pill px-3">
                                <i class="bi bi-shield-lock-fill me-1"></i> Quản trị
                            </a>
                        @endif

                        <div class="dropdown">
                            <button class="btn btn-sm btn-light border rounded-pill d-flex align-items-center gap-2 px-2 py-1" type="button" data-bs-toggle="dropdown">
                                <span class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px; font-size: 0.78rem;">
                                    {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span class="small fw-semibold text-dark d-none d-sm-inline pe-1">{{ Auth::user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <li class="px-3 py-2 border-bottom">
                                    <div class="fw-bold small">{{ Auth::user()->name }}</div>
                                    <div class="small text-muted">{{ Auth::user()->email }}</div>
                                </li>
                                <li>
                                    <a class="dropdown-item small py-2" href="{{ route('client.portal') }}">
                                        <i class="bi bi-fingerprint text-primary me-2"></i>Chấm công, OT & Hợp đồng
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item small py-2" href="{{ route('client.portal.rooms') }}">
                                        <i class="bi bi-door-open text-info me-2"></i>Đặt lịch Phòng họp Nội bộ
                                    </a>
                                </li>
                                @if(Auth::user()->canAccessBackoffice())
                                    <li>
                                        <a class="dropdown-item small py-2" href="{{ route('admin.dashboard') }}">
                                            <i class="bi bi-speedometer2 text-success me-2"></i>Trang Quản trị Phòng HCNS
                                        </a>
                                    </li>
                                @endif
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
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold px-3">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-primary rounded-pill fw-semibold px-3">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- SUB-NAV: CHUYÊN MỤC HOẠT ĐỘNG CÔNG TY (Y1.1 Menu phân loại) -->
        <nav class="wp-subnav">
            <div class="container d-flex align-items-center gap-1 overflow-auto">
                <a href="{{ route('client.home') }}" class="wp-subnav-link {{ request()->routeIs('client.home') && !request('chuyen-muc') ? 'active' : '' }}">
                    Tất cả hoạt động
                </a>
                @foreach($wpCategories as $catKey => $catLabel)
                    <a href="{{ route('client.home', ['chuyen-muc' => $catKey]) }}"
                       class="wp-subnav-link {{ request('chuyen-muc') === $catKey ? 'active' : '' }}">
                        {{ $catLabel }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <!-- MAIN WORKSPACE: SEMANTIC <article> + <aside> -->
    <div class="wp-main">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 py-2 px-3 mb-3 erp-auto-dismiss erp-no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 py-2 px-3 mb-3 erp-no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @hasSection('full_width')
                @yield('content')
            @else
                <div class="row g-4">
                    <!-- NỘI DUNG CHÍNH (<article>) -->
                    <article class="col-lg-8">
                        @yield('content')
                    </article>

                    <!-- THÔNG TIN BỔ SUNG (<aside>) -->
                    <aside class="col-lg-4 erp-no-print">
                        @yield('aside_top')

                        <!-- Chuyên mục Hoạt động Công ty -->
                        <div class="wp-card">
                            <div class="wp-aside-heading">
                                <i class="bi bi-folder2-open text-primary"></i> Chuyên mục Bản tin Nội bộ
                            </div>
                            <div class="d-flex flex-column gap-1">
                                @foreach($wpCategories as $catKey => $catLabel)
                                    <a href="{{ route('client.home', ['chuyen-muc' => $catKey]) }}"
                                       class="d-flex justify-content-between align-items-center text-decoration-none py-2 px-2 rounded {{ request('chuyen-muc') === $catKey ? 'bg-primary-subtle text-primary fw-semibold' : 'text-dark' }} small">
                                        <span>{{ $catLabel }}</span>
                                        <i class="bi bi-chevron-right text-muted"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <!-- Hoạt động được quan tâm nhiều nhất -->
                        <div class="wp-card">
                            <div class="wp-aside-heading">
                                <i class="bi bi-fire text-danger"></i> Hoạt động Xem nhiều nhất
                            </div>
                            @forelse($asideTopActivities as $top)
                                <a href="{{ route('client.announcement.show', $top->slug) }}" class="d-block text-decoration-none py-2 border-bottom">
                                    <div class="fw-semibold text-dark small mb-1">{{ $top->title }}</div>
                                    <div class="d-flex justify-content-between text-muted" style="font-size: 0.74rem;">
                                        <span><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($top->created_at)->format('d/m/Y') }}</span>
                                        <span><i class="bi bi-eye me-1"></i>{{ $top->views }} lượt xem</span>
                                    </div>
                                </a>
                            @empty
                                <div class="small text-muted">Chưa có bài hoạt động nào.</div>
                            @endforelse
                        </div>

                        <!-- Góc Vinh danh Nhân sự Tiêu biểu tháng -->
                        @if($asideFeaturedStaff->isNotEmpty())
                            <div class="wp-card">
                                <div class="wp-aside-heading">
                                    <i class="bi bi-trophy-fill text-warning"></i> Vinh danh Nhân sự Tiêu biểu
                                </div>
                                @foreach($asideFeaturedStaff as $staff)
                                    <a href="{{ route('client.employee.show', $staff->slug) }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark py-2 border-bottom">
                                        @if($staff->avatar && file_exists(public_path($staff->avatar)))
                                            <img src="{{ asset($staff->avatar) }}" alt="{{ $staff->full_name }}" class="rounded-circle object-fit-cover" style="width: 38px; height: 38px;">
                                        @else
                                            <div class="rounded-circle bg-warning-subtle text-warning-emphasis fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                                {{ mb_strtoupper(mb_substr($staff->full_name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="overflow-hidden">
                                            <div class="fw-semibold small text-truncate">{{ $staff->full_name }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ $staff->position_title }} • {{ $staff->dept_name }}</div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </aside>
                </div>
            @endif
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="wp-footer erp-no-print">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong class="text-dark">HR Workplace</strong> — Cổng làm việc & Hoạt động nội bộ Phòng Hành chính - Nhân sự
            </div>
            <div class="d-flex gap-3">
                <a href="{{ route('client.home') }}" class="text-decoration-none text-muted">Trang chủ</a>
                <a href="{{ route('client.portal') }}" class="text-decoration-none text-muted">Chấm công & OT</a>
                <a href="{{ url('/api/announcements') }}" target="_blank" class="text-decoration-none text-muted">REST API</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/admin.js') }}?v=6"></script>
</body>
</html>

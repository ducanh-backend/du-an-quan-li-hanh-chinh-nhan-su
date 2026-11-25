/* ==========================================================================
   VNSKY ENTERPRISE ERP JAVASCRIPT - HRM PHÒNG HÀNH CHÍNH
   Tách biệt 100% khỏi file Blade
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    initSidebarToggle();
    initSidebarAccordion();
    initTableCheckboxes();
    initAvatarLivePreview();
    initLeaveDaysCalculator();
    initDashboardCharts();
    initAutoDismissAlerts();
});

/**
 * 1. Thu gọn / Mở rộng Sidebar khi bấm nút tròn <<
 */
function initSidebarToggle() {
    const toggleBtn = document.getElementById('erpSidebarToggle');
    if (!toggleBtn) return;

    if (localStorage.getItem('erp_sidebar_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed');
    }

    toggleBtn.addEventListener('click', () => {
        document.body.classList.toggle('sidebar-collapsed');
        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
        localStorage.setItem('erp_sidebar_collapsed', isCollapsed ? '1' : '0');
    });
}

/**
 * 2. Đóng / Mở các mục Menu Đa cấp (Accordion Tree Menu) trên Sidebar
 */
function initSidebarAccordion() {
    const parentButtons = document.querySelectorAll('.erp-nav-parent');
    parentButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (document.body.classList.contains('sidebar-collapsed')) {
                document.body.classList.remove('sidebar-collapsed');
                localStorage.setItem('erp_sidebar_collapsed', '0');
            }
            const group = btn.closest('.erp-nav-group');
            if (group) {
                group.classList.toggle('open');
            }
        });
    });
}

/**
 * 3. Tích chọn Checkbox đầu dòng trên bảng dữ liệu ERP
 */
function initTableCheckboxes() {
    const checkAll = document.getElementById('erpCheckAll');
    const rowChecks = document.querySelectorAll('.erp-row-check');
    const bulkButtons = document.querySelectorAll('.erp-bulk-btn');

    if (!checkAll && rowChecks.length === 0) return;

    const updateSelectionState = () => {
        let checkedCount = 0;
        rowChecks.forEach((cb) => {
            const tr = cb.closest('tr');
            if (cb.checked) {
                checkedCount++;
                if (tr) tr.classList.add('row-selected');
            } else {
                if (tr) tr.classList.remove('row-selected');
            }
        });

        bulkButtons.forEach((btn) => {
            if (checkedCount > 0) {
                btn.classList.add('active-action');
                btn.removeAttribute('disabled');
            } else {
                btn.classList.remove('active-action');
                btn.setAttribute('disabled', 'disabled');
            }
        });
    };

    if (checkAll) {
        checkAll.addEventListener('change', () => {
            rowChecks.forEach((cb) => {
                cb.checked = checkAll.checked;
            });
            updateSelectionState();
        });
    }

    rowChecks.forEach((cb) => {
        cb.addEventListener('change', updateSelectionState);
    });
}

/**
 * 4. Xem trước ảnh thẻ tức thì (Live Avatar Preview) trong form Nhân sự
 */
function initAvatarLivePreview() {
    const avatarInput = document.getElementById('erpAvatarInput');
    const avatarPreview = document.getElementById('erpAvatarPreview');

    if (!avatarInput || !avatarPreview) return;

    avatarInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (event) => {
            avatarPreview.src = event.target.result;
            avatarPreview.classList.remove('d-none');
            const placeholder = document.getElementById('erpAvatarPlaceholder');
            if (placeholder) placeholder.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });
}

/**
 * 5. Tự động tính tổng số ngày nghỉ phép khi chọn Từ ngày -> Đến ngày
 */
function initLeaveDaysCalculator() {
    const startInput = document.getElementById('erpStartDate');
    const endInput = document.getElementById('erpEndDate');
    const daysBadge = document.getElementById('erpTotalDaysPreview');

    if (!startInput || !endInput || !daysBadge) return;

    const calculateDays = () => {
        if (!startInput.value || !endInput.value) return;
        const start = new Date(startInput.value);
        const end = new Date(endInput.value);
        const diffTime = end - start;
        const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24)) + 1;

        if (diffDays > 0) {
            daysBadge.textContent = `Tổng thời gian: ${diffDays} ngày`;
            daysBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2';
        } else {
            daysBadge.textContent = 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu!';
            daysBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2';
        }
    };

    startInput.addEventListener('change', calculateDays);
    endInput.addEventListener('change', calculateDays);
    calculateDays();
}

/**
 * 6. Khởi tạo Biểu đồ Thống kê trên trang Tổng quan (Chart.js)
 */
function initDashboardCharts() {
    if (typeof Chart === 'undefined') return;

    const deptCanvas = document.getElementById('erpDepartmentChart');
    if (deptCanvas) {
        const labels = JSON.parse(deptCanvas.dataset.labels || '[]');
        const values = JSON.parse(deptCanvas.dataset.values || '[]');

        new Chart(deptCanvas, {
            type: 'bar',
            data: {
                labels: labels.length ? labels : ['Chưa có phòng ban'],
                datasets: [{
                    label: 'Số lượng nhân sự',
                    data: values.length ? values : [0],
                    backgroundColor: '#0062B1',
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('erpStatusChart');
    if (statusCanvas) {
        const values = JSON.parse(statusCanvas.dataset.values || '[0,0,0,0]');
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Đang làm việc', 'Thử việc', 'Nghỉ phép', 'Đã nghỉ việc'],
                datasets: [{
                    data: values,
                    backgroundColor: ['#16A34A', '#F59E0B', '#0062B1', '#94A3B8'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 14 }
                    }
                }
            }
        });
    }
}

/**
 * 7. Tự động ẩn thông báo Flash sau 5 giây
 */
function initAutoDismissAlerts() {
    const alerts = document.querySelectorAll('.erp-auto-dismiss');
    alerts.forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });
}

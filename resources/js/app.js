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
    initElectronicSignaturePad();
    initUserEmployeeAutofill();
    initClientLiveClock();
    initDocumentTemplateEditor();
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

/**
 * 8. Bảng vẽ Chữ ký Điện tử (Signature Pad Canvas) cho Hợp đồng Điện tử & Đơn OT Điện tử
 */
function initElectronicSignaturePad() {
    const canvas = document.getElementById('erpSignatureCanvas');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const clearBtn = document.getElementById('erpClearSignatureBtn');
    const autoSignBtn = document.getElementById('erpAutoSignatureBtn');
    const hiddenInput = document.getElementById('erpSignatureDataInput');
    const signerNameInput = document.getElementById('erpSignerNameInput');
    const signForm = document.getElementById('erpSignatureForm');

    let isDrawing = false;
    let hasSignature = false;

    const setupCanvas = () => {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width > 0 ? rect.width : 460;
        canvas.height = 170;
        ctx.strokeStyle = '#004f90';
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    };

    setupCanvas();

    const modalEl = document.getElementById('erpSignModal');
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', setupCanvas);
    }

    // Nút mở modal ký số: truyền role/party và tên người ký mặc định
    document.querySelectorAll('.erp-open-sign-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetRole = btn.dataset.role || '';
            const defaultSigner = btn.dataset.signer || '';
            const modalTitle = btn.dataset.title || 'Ký số xác nhận văn bản điện tử';

            const roleInput = document.getElementById('erpSignRoleInput');
            if (roleInput) roleInput.value = targetRole;
            if (signerNameInput) signerNameInput.value = defaultSigner;

            const titleEl = document.getElementById('erpSignModalTitle');
            if (titleEl) titleEl.textContent = modalTitle;

            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasSignature = false;
        });
    });

    const getPos = (e) => {
        const rect = canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: clientX - rect.left,
            y: clientY - rect.top
        };
    };

    const startDraw = (e) => {
        isDrawing = true;
        hasSignature = true;
        const pos = getPos(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
    };

    const draw = (e) => {
        if (!isDrawing) return;
        if (e.cancelable) e.preventDefault();
        const pos = getPos(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
    };

    const stopDraw = () => {
        isDrawing = false;
    };

    canvas.addEventListener('mousedown', startDraw);
    canvas.addEventListener('mousemove', draw);
    window.addEventListener('mouseup', stopDraw);

    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    window.addEventListener('touchend', stopDraw);

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasSignature = false;
            if (hiddenInput) hiddenInput.value = '';
        });
    }

    if (autoSignBtn) {
        autoSignBtn.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const nameText = (signerNameInput && signerNameInput.value.trim()) ? signerNameInput.value.trim() : 'Đã ký điện tử';
            ctx.save();
            ctx.font = 'italic bold 30px "Times New Roman", Georgia, serif';
            ctx.fillStyle = '#004f90';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.transform(1, -0.08, -0.15, 1, 0, 0);
            ctx.fillText(nameText, canvas.width / 2, canvas.height / 2 + 12);

            ctx.beginPath();
            ctx.moveTo(canvas.width / 2 - 80, canvas.height / 2 + 30);
            ctx.quadraticCurveTo(canvas.width / 2, canvas.height / 2 + 15, canvas.width / 2 + 95, canvas.height / 2 + 26);
            ctx.strokeStyle = '#004f90';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.restore();
            hasSignature = true;
        });
    }

    if (signForm) {
        signForm.addEventListener('submit', (e) => {
            if (!hasSignature) {
                if (autoSignBtn) autoSignBtn.click();
            }
            if (hiddenInput) {
                hiddenInput.value = canvas.toDataURL('image/png');
            }
        });
    }
}

/**
 * 9. Tự động điền Họ tên & Email khi Admin chọn Nhân sự trên form Cấp tài khoản mới
 */
function initUserEmployeeAutofill() {
    const select = document.getElementById('erpUserEmployeeSelect');
    const nameInput = document.getElementById('erpUserNameInput');
    const emailInput = document.getElementById('erpUserEmailInput');

    if (!select || !nameInput || !emailInput) return;

    const fillFields = () => {
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) return;
        if (option.dataset.name) nameInput.value = option.dataset.name;
        if (option.dataset.email) emailInput.value = option.dataset.email;
    };

    select.addEventListener('change', fillFields);
    if (select.value && !nameInput.value) {
        fillFields();
    }
}

/**
 * 10. Đồng hồ đếm giờ thời gian thực trên thẻ Chấm công của Cổng Nhân viên
 */
function initClientLiveClock() {
    const clockEl = document.getElementById('wpLiveClock');
    if (!clockEl) return;

    const tick = () => {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    };

    tick();
    setInterval(tick, 1000);
}

/**
 * Trình biên tập Điều khoản Luật động: Thêm/Xóa Điều khoản & Copy biến trộn {{...}}
 */
function initDocumentTemplateEditor() {
    document.querySelectorAll('.erp-add-clause-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetSelector = btn.dataset.target;
            const container = targetSelector ? document.querySelector(targetSelector) : null;
            if (!container) return;

            const nextIndex = container.querySelectorAll('.erp-clause-item').length + 1;
            const item = document.createElement('div');
            item.className = 'border rounded-3 p-3 bg-light erp-clause-item';
            item.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <input type="text" name="clause_titles[]" value="ĐIỀU ${nextIndex}: "
                           class="form-control form-control-sm fw-bold text-primary"
                           placeholder="Nhập tiêu đề Điều khoản..." required>
                    <button type="button" class="btn btn-sm btn-outline-danger erp-remove-clause-btn" title="Xóa điều khoản này">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
                <textarea name="clause_contents[]" rows="4" class="form-control form-control-sm"
                          placeholder="Nhập nội dung chi tiết điều khoản (mỗi khoản xuống 1 dòng)..."></textarea>
            `;
            container.appendChild(item);
            item.querySelector('input')?.focus();
        });
    });

    document.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('.erp-remove-clause-btn');
        if (removeBtn) {
            const item = removeBtn.closest('.erp-clause-item');
            const container = item?.parentElement;
            if (container && container.querySelectorAll('.erp-clause-item').length <= 1) {
                alert('Văn bản cần có ít nhất 1 điều khoản!');
                return;
            }
            item?.remove();
            return;
        }

        const copyBtn = e.target.closest('.erp-copy-token');
        if (copyBtn) {
            const token = copyBtn.dataset.token || '';
            if (token && navigator.clipboard) {
                navigator.clipboard.writeText(token).then(() => {
                    const oldHtml = copyBtn.innerHTML;
                    copyBtn.classList.replace('btn-outline-secondary', 'btn-success');
                    copyBtn.innerHTML = '<i class="bi bi-check2"></i> Đã copy';
                    setTimeout(() => {
                        copyBtn.classList.replace('btn-success', 'btn-outline-secondary');
                        copyBtn.innerHTML = oldHtml;
                    }, 900);
                });
            }
        }
    });
}

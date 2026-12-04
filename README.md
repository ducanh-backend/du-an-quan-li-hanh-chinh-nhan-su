# Enterprise HR & Admin Workplace (Laravel 13)

Hệ thống **Quản trị Hành chính - Nhân sự & Cổng Làm việc Nội bộ (Enterprise HR & Administration Suite)** xây dựng trên nền tảng **Laravel 13**, **PHP 8.3**, **MySQL** và **Bootstrap 5.3**.

Dự án được thiết kế theo mô hình vận hành khép kín của doanh nghiệp thực tế, tách biệt rõ ràng giữa **Cổng Tự phục vụ Nhân viên (Employee Self-Service — `HR Workplace`)** và **Hệ thống Quản trị Nội bộ (`ERP Admin`)** gồm 3 trụ cột chính: **Quản trị Nhân sự (HR)**, **Hành chính Văn phòng (Administration)** và **Bảo mật / Truy vết Hệ thống (Enterprise System)**.

---

## 1. Kiến trúc 3 Trụ cột Nghiệp vụ (Enterprise Architecture)

### Trụ cột 1 — Quản trị Nhân sự (HR Management)
- **Tổng quan (Executive Dashboard):** 4 chỉ số KPI nhân sự & 2 biểu đồ trực quan hóa bằng `Chart.js`.
- **Phòng ban & Hồ sơ Nhân sự:** Quản lý cơ cấu phòng ban, hồ sơ nhân sự (upload ảnh đại diện tối đa 10MB), tự động khởi tạo hợp đồng ban đầu khi tiếp nhận nhân sự mới, ràng buộc xóa mềm (`SoftDeletes`).
- **Hợp đồng Lao động & Phụ lục (HR Contracts — Ký song song Giấy & Điện tử + Snapshot Immutability):** Quản trị Mẫu Luật Lao động 10 Điều khoản theo từng năm (`BLLĐ 45/2019/QH14`, `Luật BHXH 41/2024/QH15`, `Luật GDĐT 20/2023/QH15`), hỗ trợ **song song 2 hình thức ký**: (1) In bản giấy A4 ký tươi + bắt buộc Upload Scan PDF lưu chứng từ, và (2) Ký điện tử Online (HCNS gửi ký + Email &rarr; Nhân sự tự ký Bên B hoặc Báo sai yêu cầu sửa &rarr; Giám đốc ký & đóng dấu đỏ Bên A &rarr; Khóa bất biến 100%). Hỗ trợ lập Phụ lục điều chỉnh lương/vị trí và Offboarding.
- **Cấu hình Doanh nghiệp (`company_settings`):** Tách 100% thông tin pháp nhân Bên A (Tên công ty, Con dấu đỏ, MST, Địa chỉ, Người đại diện, Giờ làm việc) khỏi source code, tự động đồng bộ sang Hợp đồng, Tờ trình OT và Báo cáo Excel `.xlsx`.
- **Chấm công Real-time & Xuất Excel (`.xlsx`):** Nhân viên tự Check-in / Check-out trực tiếp trên Cổng Nội bộ; tự động tính giờ công, tổng hợp giờ OT đã duyệt 2 cấp và xuất trực tiếp file **Microsoft Excel OpenXML (`.xlsx`)** gửi kế toán.
- **Trung tâm Tờ trình & Đề xuất (Requests & Approvals Hub):** Gộp gọn 3 luồng trình ký trên cả Sidebar Admin & Cổng Nhân viên 3 Tab: (1) **Tờ trình Nghỉ phép / Nghỉ nửa buổi 0.5 ngày** (Buổi sáng / Buổi chiều, tự cộng chính xác vào Excel), (2) **Tờ trình Tăng ca (OT) 2 cấp ký số A4**, và (3) **Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính (`hr_proposals`)** (HCNS thẩm định &rarr; Giám đốc chốt lương &rarr; 1-Click khởi tạo Hợp đồng chính thức / Phụ lục bổ nhiệm &rarr; Tự động đồng bộ Lương, Chức vụ, Tên Trưởng phòng & nâng quyền RBAC `manager` + Career Timeline).

### Trụ cột 2 — Hành chính Văn phòng (Office Administration)
- **Hợp đồng Hành chính & Nhà cung cấp (`vendor_contracts`):** Quản lý 8 nhóm hợp đồng vận hành (*Thuê mặt bằng/kho, Dịch vụ tòa nhà, Bảo vệ, Vệ sinh, Chuyển phát nhanh, Mua sắm CNTT, Bảo trì máy móc, Văn phòng phẩm*), đính kèm Scan PDF, tự động cảnh báo hợp đồng sắp hết hạn (<= 30 ngày) và quy trình Trình Giám đốc phê duyệt ngân sách.
- **Quản lý Tài sản & Cấp phát Thiết bị (`assets`):** Theo dõi kho Laptop, Màn hình, Thẻ từ (`TS-2026-001`), cấp phát/thu hồi thiết bị 1-click. Thiết bị đang cấp phát hiển thị trực tiếp trên `/portal` của nhân sự và **liên thông Offboarding** (tự động cảnh báo nếu nhân sự nghỉ việc vẫn còn giữ tài sản công ty chưa bàn giao).
- **Đặt lịch Phòng họp Nội bộ (`meeting_rooms` & `room_bookings`):** Hành chính cấu hình phòng họp; nhân viên tự đặt phòng họp trên `HR Workplace` kèm **thuật toán chống trùng khung giờ (Time Overlap Detection)** theo thời gian thực.
- **Truyền thông & Văn thư Nội bộ (`announcements`):** Bảng tin hoạt động công ty, phân loại chuyên mục, đếm lượt xem và bình luận tương tác.

### Trụ cột 3 — Hệ thống, Bảo mật & Truy vết (System & Observability)
- **Phân quyền 4 Vai trò RBAC & Xác thực Email thật (Gmail SMTP):** Phân tầng rõ 4 vai trò (`admin` Giám đốc/Đại diện Bên A, `hr_staff` Chuyên viên HCNS, `manager` Trưởng phòng ban bị cô lập dữ liệu phòng mình & chặn 403 khỏi lương/hợp đồng, `employee` Nhân sự Bên B) bằng `RoleMiddleware`, chống ký hộ Bên B, tự động khóa tài khoản khi Offboarding.
- **Nhật ký Hoạt động Hệ thống (`activity_logs` — Audit Trail):** Tự động ghi vết mọi thao tác nhạy cảm (ký số hợp đồng, chấm dứt hợp đồng, duyệt OT, cấp phát/thu hồi tài sản, đặt/hủy phòng họp, xuất Excel, khóa tài khoản) kèm User ID, thời gian và địa chỉ IP.
- **RESTful JSON API:** Cung cấp các endpoint chuẩn JSON cho tích hợp Mobile App / bên thứ 3 (`/api/announcements`, `/api/departments`, `/api/employees/search`).

---

## 2. Sơ đồ Cơ sở Dữ liệu (ERD)

```mermaid
erDiagram
    DEPARTMENTS ||--o{ EMPLOYEES : "has many"
    EMPLOYEES ||--o| USERS : "linked account"
    EMPLOYEES ||--o{ CONTRACTS : "e-Contracts"
    EMPLOYEES ||--o{ ATTENDANCES : "daily logs"
    EMPLOYEES ||--o{ LEAVE_REQUESTS : "leave requests"
    EMPLOYEES ||--o{ OVERTIME_REQUESTS : "2-level OT"
    EMPLOYEES ||--o{ ASSETS : "assigned devices"
    MEETING_ROOMS ||--o{ ROOM_BOOKINGS : "scheduled slots"
    USERS ||--o{ ROOM_BOOKINGS : "books"
    USERS ||--o{ ACTIVITY_LOGS : "audit trail"
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_COMMENTS : "comments"
```

---

## 3. Điểm nhấn Kỹ thuật (Technical Highlights)

| Bài toán Kỹ thuật | Giải pháp đã triển khai |
|---|---|
| **Quản trị Mẫu Luật Lao động & Snapshot Immutability** | Cho phép Admin chỉnh sửa/nhân bản Mẫu Hợp đồng 10 Điều khoản theo từng năm Luật mới + trộn biến động `{{...}}`; khi ký số, hệ thống đóng băng Snapshot (`clauses_snapshot`) vào hợp đồng để các hợp đồng đã ký không bị thay đổi hồi tố. |
| **Chống trùng lịch Phòng họp (Interval Overlap Detection)** | Kiểm tra giao khoảng thời gian bằng truy vấn SQL có đánh index `(meeting_room_id, booking_date, status)` với điều kiện `start_time < $newEnd AND end_time > $newStart` và báo chi tiết người/khung giờ đang giữ phòng. |
| **Xuất Microsoft Excel `.xlsx` không phụ thuộc thư viện nặng** | Tự đóng gói gói chuẩn **OpenXML** (`[Content_Types].xml`, `xl/workbook.xml`, `xl/styles.xml`, `xl/worksheets/sheet1.xml`) bằng PHP native `ZipArchive`, hỗ trợ định dạng cột, màu header, tiếng Việt UTF-8 và tổng hợp công + OT 2 cấp. |
| **Chữ ký điện tử (E-Signature)** | Dùng HTML5 `<canvas>` vẽ nét mượt (hỗ trợ cả chuột & touch), mã hóa Base64 PNG lưu vào DB và kết xuất trực tiếp lên bản in A4 (`@media print`). |
| **Liên thông Nghiệp vụ Offboarding** | Khi Admin chấm dứt hợp đồng nhân sự: (1) Cập nhật trạng thái `resigned`, (2) Tự động khóa tài khoản đăng nhập `users.is_active = false`, (3) Quét bảng `assets` cảnh báo danh sách thiết bị chưa bàn giao, (4) Ghi Audit Log. |
| **An toàn Dữ liệu & Bảo mật** | Áp dụng `SoftDeletes` toàn bộ bảng nghiệp vụ, CSRF Protection, Eloquent & Query Builder chống SQL Injection, bảo vệ Admin không tự khóa/xóa chính mình. |

---

## 4. Công nghệ Sử dụng (Tech Stack)

- **Backend:** PHP 8.3+, Laravel 13, Eloquent ORM, Query Builder, Mailables (Gmail SMTP)
- **Database:** MySQL / MariaDB (12+ bảng chuẩn hóa, Foreign Keys, Composite Indexes, SoftDeletes)
- **Frontend:** Blade Templates, Bootstrap 5.3, Bootstrap Icons, Vanilla JS (Canvas E-Signature, Live Clock), Chart.js 4

---

## 5. Hướng dẫn Cài đặt & Chạy Dự án (Local Setup)

```bash
# 1. Cài đặt dependencies
composer install

# 2. Tạo file cấu hình môi trường
cp .env.example .env
php artisan key:generate

# 3. Cấu hình kết nối MySQL và Gmail SMTP trong file .env
# DB_DATABASE=php33_db
# MAIL_MAILER=smtp
# MAIL_SCHEME=smtps
# MAIL_HOST=smtp.gmail.com
# MAIL_PORT=465

# 4. Khởi tạo toàn bộ bảng cơ sở dữ liệu
php artisan migrate

# 5. Chạy server phát triển
php artisan serve
```

Truy cập:
- **Cổng Nhân viên (HR Workplace):** `http://127.0.0.1:8000`
- **Không gian Cá nhân (Chấm công, OT, Tài sản, Hợp đồng):** `http://127.0.0.1:8000/portal`
- **Đặt lịch Phòng họp Nội bộ:** `http://127.0.0.1:8000/portal/phong-hop`
- **Trang Quản trị Phòng Hành chính - Nhân sự:** `http://127.0.0.1:8000/admin`
- **REST API Endpoints:** `/api/announcements`, `/api/departments`, `/api/employees/search`

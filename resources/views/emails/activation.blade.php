<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kích hoạt tài khoản - HR Enterprise</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7fa; margin: 0; padding: 30px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background-color: #0062B1; padding: 24px; text-align: center; color: #ffffff;">
            <h2 style="margin: 0; font-size: 22px;">HR ENTERPRISE — PHÒNG HÀNH CHÍNH NHÂN SỰ</h2>
            <p style="margin: 6px 0 0 0; font-size: 13px; opacity: 0.9;">Xác thực & Kích hoạt tài khoản nội bộ</p>
        </div>
        <div style="padding: 28px; color: #1e293b; line-height: 1.65;">
            <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
            <p>Cảm ơn bạn đã đăng ký tài khoản trên <strong>Cổng Thông tin Hành chính - Nhân sự HR</strong> với địa chỉ email: <strong>{{ $user->email }}</strong>.</p>
            <p>Để hoàn tất đăng ký và bắt đầu sử dụng các tính năng (Chấm công hàng ngày, Gửi đơn nghỉ phép, Trình đơn OT, Ký Hợp đồng điện tử và Tra cứu danh bạ), vui lòng bấm vào nút bên dưới để kích hoạt tài khoản:</p>
            <div style="text-align: center; margin: 28px 0;">
                <a href="{{ $activationUrl }}" style="background-color: #0062B1; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                    KÍCH HOẠT TÀI KHOẢN NGAY
                </a>
            </div>
            <p style="font-size: 13px; color: #64748b;">Nếu nút bấm không hoạt động, bạn có thể sao chép đường dẫn sau dán vào trình duyệt:</p>
            <p style="font-size: 12px; word-break: break-all; color: #0062B1;">{{ $activationUrl }}</p>
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">
            <p style="font-size: 12px; color: #94a3b8; margin: 0;">Trân trọng,<br>Phòng Hành chính - Nhân sự (HR Enterprise)</p>
        </div>
    </div>
</body>
</html>

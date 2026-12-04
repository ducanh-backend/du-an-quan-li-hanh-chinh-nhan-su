<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đặt lại mật khẩu - HR Enterprise</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7fa; margin: 0; padding: 30px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background-color: #0062B1; padding: 24px; text-align: center; color: #ffffff;">
            <h2 style="margin: 0; font-size: 22px;">HR ENTERPRISE — KHÔI PHỤC MẬT KHẨU</h2>
            <p style="margin: 6px 0 0 0; font-size: 13px; opacity: 0.9;">Phòng Hành chính - Nhân sự</p>
        </div>
        <div style="padding: 28px; color: #1e293b; line-height: 1.65;">
            <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
            <p>Hệ thống vừa nhận được yêu cầu đặt lại mật khẩu cho tài khoản gắn với email <strong>{{ $user->email }}</strong>.</p>
            <p>Vui lòng nhấn vào nút dưới đây để tạo mật khẩu mới (đường dẫn có hiệu lực trong vòng <strong>60 phút</strong>):</p>
            <div style="text-align: center; margin: 28px 0;">
                <a href="{{ $resetUrl }}" style="background-color: #e11d48; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                    ĐẶT LẠI MẬT KHẨU MỚI
                </a>
            </div>
            <p style="font-size: 13px; color: #64748b;">Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này. Mật khẩu hiện tại của bạn vẫn an toàn.</p>
            <p style="font-size: 12px; word-break: break-all; color: #0062B1;">{{ $resetUrl }}</p>
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">
            <p style="font-size: 12px; color: #94a3b8; margin: 0;">Trân trọng,<br>Phòng Hành chính - Nhân sự (HR Enterprise)</p>
        </div>
    </div>
</body>
</html>

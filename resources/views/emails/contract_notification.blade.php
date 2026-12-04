<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thông báo Hợp đồng Lao động</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1e293b; background: #f8fafc; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
        <div style="background: #0062B1; color: #ffffff; padding: 18px 24px;">
            <h2 style="margin: 0; font-size: 18px;">{{ $company->company_name }}</h2>
            <div style="font-size: 13px; opacity: 0.9;">{{ $company->hr_department_name }}</div>
        </div>
        <div style="padding: 24px;">
            <p>Xin chào <strong>{{ $contract->employee->full_name ?? 'Anh/Chị' }}</strong>,</p>

            @if($event === 'activated')
                <p>Hợp đồng lao động số <strong>{{ $contract->contract_code }}</strong> ({{ $contract->contract_type }}) của bạn đã hoàn tất ký kết đầy đủ hai bên và <strong>chính thức có hiệu lực</strong>.</p>
                <p>Bạn có thể đăng nhập vào <strong>HR Workplace</strong> để xem lại văn bản A4 đầy đủ 10 điều khoản hoặc tải bản lưu hồ sơ bất cứ lúc nào.</p>
            @else
                <p>{{ $company->hr_department_name }} vừa hoàn tất soạn thảo Hợp đồng lao động số <strong>{{ $contract->contract_code }}</strong> ({{ $contract->contract_type }}) và gửi tới bạn để kiểm tra, đối chiếu thông tin và thực hiện ký xác nhận (Bên B).</p>
                <p>Nếu phát hiện thông tin chưa chính xác (mức lương, CCCD, thời hạn...), bạn có thể bấm nút <strong>"Báo sai / Yêu cầu điều chỉnh"</strong> ngay trên trang hợp đồng.</p>
            @endif

            <div style="background: #f1f5f9; padding: 12px 16px; border-radius: 8px; margin: 16px 0; font-size: 14px;">
                <div><strong>Số hợp đồng:</strong> {{ $contract->contract_code }}</div>
                <div><strong>Loại hợp đồng:</strong> {{ $contract->contract_type }}</div>
                <div><strong>Hiệu lực từ:</strong> {{ optional($contract->start_date)->format('d/m/Y') }}</div>
            </div>

            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $actionUrl }}" style="display: inline-block; background: #0062B1; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
                    {{ $event === 'activated' ? 'Xem Hợp đồng đã hoàn tất' : 'Kiểm tra & Ký Hợp đồng ngay' }}
                </a>
            </div>

            <p style="font-size: 12px; color: #64748b; margin-top: 24px;">
                Email được gửi tự động từ hệ thống Quản trị Hành chính - Nhân sự {{ $company->company_name }}.
            </p>
        </div>
    </div>
</body>
</html>

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CompanySetting extends Model
{
    protected $table = 'company_settings';

    protected $fillable = [
        'company_name',
        'company_short_name',
        'hr_department_name',
        'tax_code',
        'address',
        'city',
        'phone',
        'email',
        'representative_name',
        'representative_title',
        'work_hours_text',
        'payday_text',
    ];

    public static function defaults(): array
    {
        return [
            'company_name' => 'CÔNG TY CỔ PHẦN DOANH NGHIỆP HR',
            'company_short_name' => 'CÔNG TY CP HR',
            'hr_department_name' => 'PHÒNG HÀNH CHÍNH - NHÂN SỰ',
            'tax_code' => '0108899668',
            'address' => 'Tòa nhà HR Enterprise Tower, Quận Cầu Giấy, Thành phố Hà Nội',
            'city' => 'Hà Nội',
            'phone' => '024 3999 8888',
            'email' => 'hcns@hr.vn',
            'representative_name' => 'Trưởng phòng Hành chính - Nhân sự',
            'representative_title' => 'Đại diện theo ủy quyền — Phòng Hành chính - Nhân sự',
            'work_hours_text' => '08 giờ/ngày (44 – 48 giờ/tuần). Buổi sáng từ 08h00 đến 12h00, buổi chiều từ 13h00 đến 17h30',
            'payday_text' => 'Từ ngày 05 đến ngày 10 của tháng kế tiếp thông qua chuyển khoản ngân hàng',
        ];
    }

    /**
     * Lấy cấu hình doanh nghiệp hiện tại (an toàn kể cả trước khi migrate)
     */
    public static function current(): self
    {
        try {
            if (Schema::hasTable('company_settings')) {
                $setting = self::first();
                if ($setting) {
                    return $setting;
                }
                return self::create(self::defaults());
            }
        } catch (\Throwable) {
            // Fallback khi chạy ngoài ngữ cảnh DB
        }

        return new self(self::defaults());
    }
}

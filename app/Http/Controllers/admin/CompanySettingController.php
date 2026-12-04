<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use Illuminate\Http\Request;

class CompanySettingController extends Controller
{
    /**
     * Form Cấu hình Thông tin Pháp nhân Doanh nghiệp (Bên A) & Quy chế chung
     */
    public function edit()
    {
        $setting = CompanySetting::current();

        return view('admin.settings.edit', compact('setting'));
    }

    /**
     * Lưu Cấu hình Doanh nghiệp -> Tự động đồng bộ Hợp đồng, Tờ trình OT, Con dấu đỏ và Excel
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'company_short_name' => ['required', 'string', 'max:80'],
            'hr_department_name' => ['required', 'string', 'max:120'],
            'tax_code' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'representative_name' => ['required', 'string', 'max:120'],
            'representative_title' => ['required', 'string', 'max:150'],
            'work_hours_text' => ['required', 'string', 'max:255'],
            'payday_text' => ['required', 'string', 'max:255'],
        ], [
            'company_name.required' => 'Vui lòng nhập tên đầy đủ của Doanh nghiệp.',
            'company_short_name.required' => 'Vui lòng nhập tên viết tắt in trên con dấu đỏ.',
            'hr_department_name.required' => 'Vui lòng nhập tên Phòng Hành chính - Nhân sự.',
            'city.required' => 'Vui lòng nhập địa danh (Tỉnh/Thành phố) ký văn bản.',
            'representative_name.required' => 'Vui lòng nhập họ tên Người đại diện pháp luật / ký Bên A.',
        ]);

        $setting = CompanySetting::current();
        if ($setting->exists) {
            $setting->update($validated);
        } else {
            $setting = CompanySetting::create($validated);
        }

        ActivityLog::record(
            'Hệ thống',
            'Cập nhật Cấu hình Doanh nghiệp',
            'Đã cập nhật thông tin pháp nhân: ' . $setting->company_name . ' (MST: ' . ($setting->tax_code ?: 'N/A') . ').'
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Đã lưu Cấu hình Doanh nghiệp! Toàn bộ Hợp đồng điện tử, Tờ trình OT, Con dấu đỏ và Báo cáo Excel đã được đồng bộ.');
    }
}

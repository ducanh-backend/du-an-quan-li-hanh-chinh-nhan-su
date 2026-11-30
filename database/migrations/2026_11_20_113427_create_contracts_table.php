<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng contracts (Quản lý Hợp đồng Lao động & Chấm dứt hợp đồng)
     */
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('contract_code', 30)->unique();            // Số HĐ (VD: HD-2026-001)
            $table->string('contract_type', 100);                     // Thử việc 2 tháng | Hợp đồng 1 năm | Hợp đồng 3 năm | Không xác định thời hạn
            $table->decimal('base_salary', 15, 0)->default(0);        // Mức lương cơ bản theo HĐ (VNĐ)
            $table->date('start_date');                               // Ngày bắt đầu hiệu lực
            $table->date('end_date')->nullable();                     // Ngày hết hạn (null nếu Không thời hạn)
            $table->string('status', 30)->default('active');          // active (Đang hiệu lực) | expired (Hết hạn) | terminated (Đã chấm dứt)
            $table->date('terminated_at')->nullable();                // Ngày chấm dứt hợp đồng (khi nhân viên nghỉ việc)
            $table->text('termination_reason')->nullable();           // Lý do chấm dứt hợp đồng / nghỉ việc
            $table->text('notes')->nullable();                        // Ghi chú điều khoản
            $table->timestamps();
            $table->softDeletes();                                    // Xóa mềm (Chỉ ẩn trên giao diện, giữ trong CSDL)
        });
    }

    /**
     * Xóa bảng contracts khi rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};

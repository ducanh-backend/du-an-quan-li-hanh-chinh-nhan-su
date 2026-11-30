<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng leave_requests (Quản lý Đơn xin nghỉ phép & Công tác)
     */
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            // Khóa ngoại liên kết tới bảng nhân sự (employees)
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('leave_type', 100)->default('Nghỉ phép năm'); // Loại nghỉ phép
            $table->date('start_date');                                  // Nghỉ từ ngày
            $table->date('end_date');                                    // Đến hết ngày
            $table->unsignedInteger('total_days')->default(1);           // Tổng số ngày nghỉ
            $table->text('reason');                                      // Lý do xin nghỉ
            $table->string('status', 30)->default('pending');            // pending | approved | rejected
            $table->text('admin_note')->nullable();                      // Ý kiến phê duyệt của Phòng Hành chính
            $table->timestamps();
            $table->softDeletes();                                       // Xóa mềm (Chỉ ẩn trên giao diện, giữ trong CSDL)
        });
    }

    /**
     * Xóa bảng leave_requests khi rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};

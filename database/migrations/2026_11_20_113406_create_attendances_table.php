<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng attendances (Chấm công hàng ngày - Nhân viên tự Check-in/Check-out ở Client & Admin theo dõi)
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('work_date');                                // Ngày làm việc
            $table->time('check_in')->nullable();                     // Giờ vào ca (VD: 08:00)
            $table->time('check_out')->nullable();                    // Giờ tan ca (VD: 17:30)
            $table->decimal('work_hours', 4, 1)->default(0);          // Tổng số giờ công trong ngày
            $table->string('status', 30)->default('present');         // present (Đúng giờ) | late (Đi muộn) | on_leave (Nghỉ có phép) | absent (Vắng mặt)
            $table->string('note', 255)->nullable();                  // Ghi chú chấm công
            $table->timestamps();
            $table->softDeletes();                                    // Xóa mềm (Chỉ ẩn trên giao diện, giữ trong CSDL)

            $table->unique(['employee_id', 'work_date']);
        });
    }

    /**
     * Xóa bảng attendances khi rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};

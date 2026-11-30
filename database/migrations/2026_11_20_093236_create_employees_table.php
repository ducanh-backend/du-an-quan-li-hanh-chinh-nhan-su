<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng employees (Hồ sơ Nhân sự - Y3.2)
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            // Khóa ngoại liên kết tới bảng phòng ban
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->string('employee_code', 20)->unique();            // Mã nhân viên (VD: NV001)
            $table->string('full_name', 120);                         // Họ và tên nhân viên
            $table->string('slug', 150)->unique();                    // Đường dẫn thân thiện
            $table->string('avatar')->nullable();                     // Ảnh thẻ nhân viên
            $table->enum('gender', ['Nam', 'Nữ', 'Khác'])->default('Nam');
            $table->date('date_of_birth')->nullable();                // Ngày sinh
            $table->string('identity_number', 25)->nullable();        // Số CCCD/CMND
            $table->string('email', 150)->unique();                   // Email công việc
            $table->string('phone', 25)->nullable();                  // Số điện thoại
            $table->string('address')->nullable();                    // Địa chỉ thường trú
            $table->string('position_title', 100);                    // Chức vụ (Trưởng phòng, Chuyên viên...)
            $table->string('contract_type', 100)->default('Chính thức'); // Loại hợp đồng
            $table->decimal('base_salary', 15, 0)->default(0);        // Mức lương cơ bản (VNĐ)
            $table->date('hire_date');                                // Ngày vào làm
            $table->string('status', 30)->default('active');          // active | probation | on_leave | resigned
            $table->boolean('is_featured')->default(false);           // Nhân sự tiêu biểu
            $table->unsignedInteger('views')->default(0);             // Lượt xem hồ sơ
            $table->text('notes')->nullable();                        // Ghi chú / Đánh giá hành chính
            $table->timestamps();
            $table->softDeletes();                                    // Xóa mềm (Chỉ ẩn trên giao diện, giữ trong CSDL)
        });
    }

    /**
     * Xóa bảng employees khi rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};

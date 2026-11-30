<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng departments (Phòng ban - Y3.1)
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();            // Mã phòng ban (VD: HCNS, IT, KT)
            $table->string('name', 150);                     // Tên phòng ban
            $table->string('slug', 160)->unique();           // Đường dẫn thân thiện
            $table->string('manager_name', 100)->nullable(); // Tên trưởng phòng
            $table->string('phone', 30)->nullable();         // Số điện thoại liên hệ
            $table->text('description')->nullable();         // Mô tả chức năng, nhiệm vụ
            $table->boolean('is_active')->default(true);     // Trạng thái hoạt động (1: Đang hoạt động, 0: Tạm ngưng)
            $table->timestamps();
            $table->softDeletes();                           // Xóa mềm (Chỉ ẩn trên giao diện, giữ trong CSDL)
        });
    }

    /**
     * Xóa bảng departments khi rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};

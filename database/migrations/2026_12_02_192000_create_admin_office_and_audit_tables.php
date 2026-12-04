<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Khởi tạo 4 bảng chuẩn Hành chính Văn phòng & Truy vết Hệ thống (Portfolio Upgrade):
     * 1. assets: Quản lý tài sản & cấp phát thiết bị công ty
     * 2. meeting_rooms: Danh mục phòng họp nội bộ
     * 3. room_bookings: Lịch đặt phòng họp (chống trùng khung giờ)
     * 4. activity_logs: Nhật ký hoạt động hệ thống (Audit Trail)
     */
    public function up(): void
    {
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->string('asset_code', 30)->unique();
                $table->string('name', 150);
                $table->string('category', 80)->default('Máy tính / Laptop');
                $table->string('serial_number', 100)->nullable();
                $table->date('purchase_date')->nullable();
                $table->decimal('purchase_price', 15, 0)->default(0);
                $table->enum('status', ['available', 'assigned', 'maintenance', 'retired'])->default('available');
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->date('assigned_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('meeting_rooms')) {
            Schema::create('meeting_rooms', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 120);
                $table->unsignedInteger('capacity')->default(10);
                $table->string('location', 150)->nullable();
                $table->string('equipments', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('room_bookings')) {
            Schema::create('room_bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meeting_room_id')->constrained('meeting_rooms')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('title', 180);
                $table->date('booking_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedInteger('attendees_count')->default(2);
                $table->enum('status', ['approved', 'cancelled'])->default('approved');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['meeting_room_id', 'booking_date', 'status'], 'idx_room_booking_slot');
            });
        }

        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('module', 60);
                $table->string('action', 120);
                $table->text('description');
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['module', 'created_at'], 'idx_activity_module_date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('room_bookings');
        Schema::dropIfExists('meeting_rooms');
        Schema::dropIfExists('assets');
    }
};

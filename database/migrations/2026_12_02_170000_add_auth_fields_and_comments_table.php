<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Y2 & Y1:
     * 1. Bổ sung cột phân quyền (role), liên kết nhân sự (employee_id) và kích hoạt email (activation_token, is_active) cho bảng users
     * 2. Tạo bảng employee_comments (Bình luận / Đánh giá nội bộ trong trang Chi tiết hồ sơ nhân sự - Y1)
     * 3. Khởi tạo sẵn 1 tài khoản Quản trị viên Phòng Hành chính mặc định (admin@hr.vn / 12345678)
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'role')) {
                    $table->string('role', 30)->default('employee')->after('password'); // admin | employee
                }
                if (!Schema::hasColumn('users', 'employee_id')) {
                    $table->foreignId('employee_id')->nullable()->after('role')->constrained('employees')->nullOnDelete();
                }
                if (!Schema::hasColumn('users', 'activation_token')) {
                    $table->string('activation_token', 100)->nullable()->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(false)->after('activation_token');
                }
            });

            // Tạo sẵn tài khoản Admin mặc định nếu chưa tồn tại để đăng nhập /admin ngay sau khi migrate
            $adminExists = DB::table('users')->where('email', 'admin@hr.vn')->exists();
            if (!$adminExists) {
                DB::table('users')->insert([
                    'name' => 'Quản trị viên Phòng Hành chính',
                    'email' => 'admin@hr.vn',
                    'password' => Hash::make('12345678'),
                    'role' => 'admin',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (!Schema::hasTable('employee_comments')) {
            Schema::create('employee_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('content');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_comments');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'employee_id')) {
                    $table->dropForeign(['employee_id']);
                    $table->dropColumn('employee_id');
                }
                foreach (['role', 'activation_token', 'is_active'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

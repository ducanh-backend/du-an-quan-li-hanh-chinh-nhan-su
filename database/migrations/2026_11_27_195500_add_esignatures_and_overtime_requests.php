<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung các trường Chữ ký Điện tử (e-Signature) cho bảng contracts
     * và tạo bảng overtime_requests (Đơn đăng ký OT Điện tử 2 cấp ký số)
     */
    public function up(): void
    {
        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('contracts', 'employee_signature')) {
                    $table->longText('employee_signature')->nullable();
                    $table->timestamp('employee_signed_at')->nullable();
                    $table->string('employer_signer_name', 120)->nullable();
                    $table->longText('employer_signature')->nullable();
                    $table->timestamp('employer_signed_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('overtime_requests')) {
            Schema::create('overtime_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_code', 30)->unique();            // Mã văn bản điện tử (VD: OT-2026-001)
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('ot_date');                                 // Ngày đăng ký tăng ca
                $table->time('start_time');                              // Giờ bắt đầu OT (VD: 17:30)
                $table->time('end_time');                                // Giờ kết thúc OT (VD: 20:30)
                $table->decimal('total_hours', 4, 1)->default(1);        // Tổng số giờ OT
                $table->string('ot_type', 100)->default('Ngày thường (150%)');
                $table->text('reason');                                  // Lý do & Nội dung công việc tăng ca
                $table->string('deliverable', 255)->nullable();          // Kết quả / Sản phẩm bàn giao sau ca OT

                // 1. Chữ ký điện tử của Người lập đơn (Nhân viên)
                $table->longText('employee_signature')->nullable();
                $table->timestamp('employee_signed_at')->nullable();

                // 2. Chữ ký điện tử của Trưởng bộ phận (Cấp 1)
                $table->string('manager_status', 30)->default('pending'); // pending | approved | rejected
                $table->string('manager_signer_name', 120)->nullable();
                $table->longText('manager_signature')->nullable();
                $table->timestamp('manager_signed_at')->nullable();

                // 3. Chữ ký điện tử của Phòng Hành chính - Nhân sự (Cấp 2 - Bạn)
                $table->string('hr_status', 30)->default('pending');      // pending | approved | rejected
                $table->string('hr_signer_name', 120)->nullable();
                $table->longText('hr_signature')->nullable();
                $table->timestamp('hr_signed_at')->nullable();
                $table->text('admin_note')->nullable();

                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');

        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'employee_signature')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->dropColumn([
                    'employee_signature',
                    'employee_signed_at',
                    'employer_signer_name',
                    'employer_signature',
                    'employer_signed_at',
                ]);
            });
        }
    }
};

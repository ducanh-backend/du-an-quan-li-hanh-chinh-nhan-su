<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1. Mở rộng bảng contracts (Hợp đồng Lao động - HR Contracts):
     *    - Phụ lục hợp đồng (parent_contract_id)
     *    - Hỗ trợ Ký song song (signing_method: paper | electronic, signed_scan_path, paper_signed_at)
     *    - Vòng đời ký duyệt chặt chẽ (created_by, sent_for_signature_at, revision_note, revision_requested_at, employer_signed_by)
     * 2. Tạo bảng mới vendor_contracts (Hợp đồng Hành chính & Nhà cung cấp - Admin Contracts)
     */
    public function up(): void
    {
        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('contracts', 'parent_contract_id')) {
                    $table->foreignId('parent_contract_id')->nullable()->after('document_template_id')->constrained('contracts')->nullOnDelete();
                }
                if (!Schema::hasColumn('contracts', 'signing_method')) {
                    $table->string('signing_method', 20)->default('paper')->after('status'); // paper | electronic
                }
                if (!Schema::hasColumn('contracts', 'signed_scan_path')) {
                    $table->string('signed_scan_path', 255)->nullable()->after('signing_method');
                }
                if (!Schema::hasColumn('contracts', 'paper_signed_at')) {
                    $table->date('paper_signed_at')->nullable()->after('signed_scan_path');
                }
                if (!Schema::hasColumn('contracts', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('paper_signed_at')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('contracts', 'sent_for_signature_at')) {
                    $table->timestamp('sent_for_signature_at')->nullable()->after('created_by');
                }
                if (!Schema::hasColumn('contracts', 'revision_note')) {
                    $table->text('revision_note')->nullable()->after('sent_for_signature_at');
                }
                if (!Schema::hasColumn('contracts', 'revision_requested_at')) {
                    $table->timestamp('revision_requested_at')->nullable()->after('revision_note');
                }
                if (!Schema::hasColumn('contracts', 'employer_signed_by')) {
                    $table->foreignId('employer_signed_by')->nullable()->after('employer_signed_at')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('vendor_contracts')) {
            Schema::create('vendor_contracts', function (Blueprint $table) {
                $table->id();
                $table->string('contract_code', 40)->unique();
                $table->string('title', 200);
                $table->string('category', 100);
                $table->string('vendor_name', 180);
                $table->string('vendor_tax_code', 40)->nullable();
                $table->string('vendor_representative', 120)->nullable();
                $table->string('vendor_phone', 40)->nullable();
                $table->string('vendor_email', 120)->nullable();
                $table->string('vendor_address', 255)->nullable();
                $table->decimal('contract_value', 15, 0)->default(0);
                $table->string('payment_cycle', 60)->default('Hàng tháng');
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->boolean('auto_renew')->default(false);
                $table->unsignedInteger('remind_days_before')->default(30);
                $table->string('status', 30)->default('draft'); // draft | pending_approval | active | expired | terminated
                $table->string('attachment_path', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->date('terminated_at')->nullable();
                $table->text('termination_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'end_date'], 'idx_vendor_contract_expiry');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_contracts');

        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                foreach (['parent_contract_id', 'created_by', 'employer_signed_by'] as $fk) {
                    if (Schema::hasColumn('contracts', $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                foreach (['signing_method', 'signed_scan_path', 'paper_signed_at', 'sent_for_signature_at', 'revision_note', 'revision_requested_at'] as $col) {
                    if (Schema::hasColumn('contracts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng announcements (Hoạt động & Thông báo nội bộ của Công ty)
     * và announcement_comments (Bình luận / Tương tác của nhân viên dưới từng hoạt động)
     */
    public function up(): void
    {
        if (!Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->string('slug', 220)->unique();
                $table->string('category', 80)->default('thong-bao'); // thong-bao | su-kien | chinh-sach | vinh-danh
                $table->string('thumbnail')->nullable();
                $table->text('summary')->nullable();
                $table->longText('content');
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('views')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('announcement_comments')) {
            Schema::create('announcement_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('content');
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_comments');
        Schema::dropIfExists('announcements');
    }
};

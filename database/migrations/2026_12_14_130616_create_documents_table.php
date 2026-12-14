<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 50)->unique(); // Số hiệu văn bản (VD: 125/CV-UBND)
            $table->string('title'); // Trích yếu nội dung
            $table->text('summary')->nullable();
            $table->enum('type', ['incoming', 'outgoing', 'internal']); // Đến, Đi, Nội bộ
            // Phân loại độ mật để áp dụng chính sách truy cập
            $table->enum('confidentiality', ['normal', 'confidential', 'secret'])->default('normal');
            // Trạng thái luồng xử lý
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'archived'])->default('draft');
            $table->date('issued_date'); // Ngày ban hành
            $table->date('deadline')->nullable(); // Hạn xử lý

            $table->foreignId('created_by')->constrained('users'); // Văn thư/Người tạo
            $table->foreignId('approved_by')->nullable()->constrained('users'); // Lãnh đạo ký duyệt
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes(); // Xóa mềm: giữ lại dữ liệu phục vụ điều tra sự cố
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};

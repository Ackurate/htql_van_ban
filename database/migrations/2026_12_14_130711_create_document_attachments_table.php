<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->string('original_name'); // Tên file gốc hiển thị cho người dùng
            $table->string('storage_path'); // Đường dẫn lưu trong storage/app/private (tên file đã băm UUID)
            $table->string('mime_type', 100); // Chỉ cho phép application/pdf, docx...
            $table->unsignedBigInteger('file_size'); // Tính bằng byte
            $table->string('file_hash', 64); // Mã SHA-256 kiểm tra tính toàn vẹn file (Integrity)
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
    }
};

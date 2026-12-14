<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50); // VD: LOGIN_FAILED, VIEW_DOC, DOWNLOAD_FILE, APPROVE_DOC
            $table->string('target_type', 100)->nullable(); // Tên Model bị tác động (VD: App\Models\Document)
            $table->unsignedBigInteger('target_id')->nullable(); // ID bản ghi bị tác động
            $table->json('old_values')->nullable(); // Dữ liệu trước khi sửa
            $table->json('new_values')->nullable(); // Dữ liệu sau khi sửa
            $table->string('ip_address', 45)->nullable(); // Hỗ trợ cả IPv4 và IPv6
            $table->text('user_agent')->nullable(); // Thông tin trình duyệt/thiết bị
            $table->timestamp('created_at')->useCurrent(); // Chỉ lưu thời điểm tạo, không cho phép sửa/xóa log
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};

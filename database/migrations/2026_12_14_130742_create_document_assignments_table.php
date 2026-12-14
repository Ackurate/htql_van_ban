<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Người nhận xử lý
            $table->foreignId('assigned_by')->constrained('users'); // Lãnh đạo/Văn thư chuyển tiếp
            $table->enum('permission', ['view', 'process', 'approve'])->default('view');
            $table->text('instruction')->nullable(); // Ý kiến chỉ đạo của lãnh đạo
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'user_id']); // Tránh giao trùng 1 văn bản cho 1 người nhiều lần
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_assignments');
    }
};

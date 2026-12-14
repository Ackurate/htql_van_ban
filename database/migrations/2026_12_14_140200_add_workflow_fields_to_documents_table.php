<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('type')->constrained('departments')->nullOnDelete();
            $table->foreignId('target_department_id')->nullable()->after('department_id')->constrained('departments')->nullOnDelete();
            $table->text('approval_note')->nullable()->after('approved_at');
            $table->timestamp('completed_at')->nullable()->after('approval_note');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_department_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['approval_note', 'completed_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_assignments', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('instruction');
            $table->text('progress_note')->nullable()->after('status');
            $table->timestamp('completed_at')->nullable()->after('progress_note');
        });
    }

    public function down(): void
    {
        Schema::table('document_assignments', function (Blueprint $table) {
            $table->dropColumn(['status', 'progress_note', 'completed_at']);
        });
    }
};

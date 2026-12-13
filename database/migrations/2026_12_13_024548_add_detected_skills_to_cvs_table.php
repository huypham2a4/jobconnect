<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lưu kết quả đọc nội dung CV: danh sách id kỹ năng tìm thấy trong tệp và thời điểm quét.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cvs', function (Blueprint $table) {
            $table->json('detected_skill_ids')->nullable()->after('is_primary');
            $table->timestamp('skills_scanned_at')->nullable()->after('detected_skill_ids');
        });
    }

    public function down(): void
    {
        Schema::table('cvs', function (Blueprint $table) {
            $table->dropColumn(['detected_skill_ids', 'skills_scanned_at']);
        });
    }
};

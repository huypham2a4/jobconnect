<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CV tạo trực tiếp trên JobConnect (CV online): nội dung lưu dạng JSON, không có tệp đính kèm nên file_path được phép rỗng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cvs', function (Blueprint $table) {
            $table->json('content')->nullable()->after('file_type');
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cvs', function (Blueprint $table) {
            $table->dropColumn('content');
        });
    }
};

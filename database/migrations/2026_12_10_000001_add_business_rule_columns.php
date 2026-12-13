<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bổ sung các cột phục vụ quy tắc nghiệp vụ:
 * - job_posts.work_mode: tách "mô hình làm việc" (tại văn phòng / từ xa / kết hợp) khỏi "hình thức" (toàn thời gian / bán thời gian / thực tập).
 * - companies.tax_code: mã số thuế, bắt buộc có trước khi Admin xác thực doanh nghiệp.
 * - interviews.candidate_response: ứng viên xác nhận hoặc từ chối lịch phỏng vấn.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_posts', function (Blueprint $table): void {
            $table->enum('work_mode', ['onsite', 'remote', 'hybrid'])->default('onsite')->after('type');
        });

        // Dữ liệu cũ: "remote"/"hybrid" từng được lưu ở cột type -> chuyển sang work_mode, type về toàn thời gian.
        DB::table('job_posts')->where('type', 'remote')->update(['type' => 'full-time', 'work_mode' => 'remote']);
        DB::table('job_posts')->where('type', 'hybrid')->update(['type' => 'full-time', 'work_mode' => 'hybrid']);

        Schema::table('companies', function (Blueprint $table): void {
            $table->string('tax_code', 20)->nullable()->after('name');
        });

        // Tin của doanh nghiệp chưa xác thực không được hiển thị công khai -> đưa về hàng chờ duyệt.
        DB::table('job_posts')
            ->where('status', 'approved')
            ->whereIn('company_id', DB::table('companies')->where('is_verified', false)->select('id'))
            ->update(['status' => 'pending']);

        Schema::table('interviews', function (Blueprint $table): void {
            $table->string('candidate_response', 20)->nullable()->after('status');
            $table->string('candidate_note', 500)->nullable()->after('candidate_response');
            $table->timestamp('responded_at')->nullable()->after('candidate_note');
        });
    }

    public function down(): void
    {
        Schema::table('interviews', function (Blueprint $table): void {
            $table->dropColumn(['candidate_response', 'candidate_note', 'responded_at']);
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn('tax_code');
        });

        DB::table('job_posts')->where('work_mode', 'remote')->where('type', 'full-time')->update(['type' => 'remote']);
        DB::table('job_posts')->where('work_mode', 'hybrid')->where('type', 'full-time')->update(['type' => 'hybrid']);

        Schema::table('job_posts', function (Blueprint $table): void {
            $table->dropColumn('work_mode');
        });
    }
};

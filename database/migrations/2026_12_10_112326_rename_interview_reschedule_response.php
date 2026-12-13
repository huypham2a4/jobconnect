<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tách hai phản hồi của ứng viên với lịch phỏng vấn:
 * - "reschedule": xin đổi lịch (trước đây lưu là "declined").
 * - "declined": từ chối phỏng vấn, rút khỏi vị trí.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('interviews')->where('candidate_response', 'declined')->update(['candidate_response' => 'reschedule']);
    }

    public function down(): void
    {
        DB::table('interviews')->whereIn('candidate_response', ['reschedule', 'declined'])->update(['candidate_response' => 'declined']);
    }
};

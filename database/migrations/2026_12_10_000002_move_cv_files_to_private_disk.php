<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * CV chứa thông tin cá nhân nên không được nằm trong thư mục public (truy cập thẳng qua /storage/...).
 * Chuyển toàn bộ tệp CV sang disk "local" (storage/app/private); chỉ tải được qua route có kiểm tra quyền.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->moveFiles(Storage::disk('public'), Storage::disk('local'));
    }

    public function down(): void
    {
        $this->moveFiles(Storage::disk('local'), Storage::disk('public'));
    }

    private function moveFiles($from, $to): void
    {
        DB::table('cvs')->whereNotNull('file_path')->orderBy('id')->each(function (object $cv) use ($from, $to): void {
            if ($from->exists($cv->file_path) && $to->missing($cv->file_path)) {
                $to->put($cv->file_path, $from->get($cv->file_path));
            }

            if ($to->exists($cv->file_path)) {
                $from->delete($cv->file_path);
            }
        });
    }
};

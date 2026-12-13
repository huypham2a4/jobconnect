<?php

use App\Models\Interview;
use App\Models\JobPost;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Dữ liệu demo được seed với hạn nộp tính từ ngày seed, nên sau vài tuần đa số tin bị hết hạn.
 * Lệnh này kéo hạn nộp của tin đang duyệt/chờ duyệt về 14-44 ngày tới (trong giới hạn 60 ngày)
 * và dời các lịch phỏng vấn đã qua sang những ngày tới. Chạy lại trước mỗi buổi demo:
 *   php artisan jobconnect:refresh-demo --dry-run
 *   php artisan jobconnect:refresh-demo
 */
Artisan::command('jobconnect:refresh-demo {--dry-run : Chỉ xem trước, không ghi vào database}', function () {
    // Các tin mẫu cố ý để "đã hết hạn" nhằm minh họa trạng thái hết hạn.
    $expiredSamples = ['demo-extended-097', 'demo-extended-098', 'demo-extended-099', 'demo-extended-100'];
    $today = Carbon::today();

    $jobs = JobPost::whereIn('status', ['approved', 'pending'])
        ->where('deadline', '<', $today->copy()->addDays(7)->toDateString())
        ->whereNotIn('slug', $expiredSamples)
        ->orderBy('id')
        ->get();

    $interviews = Interview::where('status', 'scheduled')
        ->where('interview_date', '<', now())
        ->whereHas('application', fn ($q) => $q->where('status', 'interview'))
        ->orderBy('id')
        ->get();

    $this->table(['Nội dung', 'Số lượng'], [
        ['Tin đang duyệt/chờ duyệt hết hạn hoặc còn dưới 7 ngày', $jobs->count()],
        ['Lịch phỏng vấn đã qua nhưng vẫn "Đã lên lịch"', $interviews->count()],
    ]);

    if ($this->option('dry-run')) {
        $this->info('Chế độ xem trước: chưa thay đổi dữ liệu.');

        return;
    }

    DB::transaction(function () use ($jobs, $interviews, $today): void {
        foreach ($jobs as $job) {
            $job->update(['deadline' => $today->copy()->addDays(14 + $job->id % 31)->toDateString()]);
        }

        foreach ($interviews as $interview) {
            $time = $interview->interview_date;
            $interview->update([
                'interview_date' => $today->copy()->addDays(2 + $interview->id % 10)->setTime($time->hour, $time->minute),
            ]);
        }
    });

    $this->info('Đã gia hạn '.$jobs->count().' tin và dời '.$interviews->count().' lịch phỏng vấn. Hiện có '.JobPost::active()->count().' tin hiển thị công khai.');
})->purpose('Gia hạn tin tuyển dụng và lịch phỏng vấn của dữ liệu demo cho buổi báo cáo');

<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_post_id',
        'user_id',
        'cv_id',
        'cover_letter',
        'status',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
        ];
    }

    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cv(): BelongsTo
    {
        return $this->belongsTo(Cv::class);
    }

    public function interview(): HasOne
    {
        return $this->hasOne(Interview::class);
    }

    /** Mỗi ứng viên được nộp tối đa bấy nhiêu lần cho một tin (rút hồ sơ rồi nộp lại tính là một lần nữa). */
    public const MAX_SUBMISSIONS_PER_JOB = 2;

    /**
     * Trạng thái hiện tại dưới dạng Enum (cột status vẫn lưu chuỗi trong database).
     */
    public function statusEnum(): ?ApplicationStatus
    {
        return ApplicationStatus::tryFrom((string) $this->status);
    }

    public function isFinal(): bool
    {
        return $this->statusEnum()?->isFinal() ?? false;
    }

    public function canTransitionTo(string $status): bool
    {
        $current = $this->statusEnum();
        $target = ApplicationStatus::tryFrom($status);

        if (! $current || ! $target || $current->isFinal()) {
            return false;
        }

        return $target->step() > $current->step();
    }

    /**
     * Các trạng thái nhà tuyển dụng có thể chọn từ trạng thái hiện tại (mời phỏng vấn phải đi qua form xếp lịch).
     *
     * @return array<int, string>
     */
    public function nextStatusesForEmployer(): array
    {
        return array_values(array_filter(
            [ApplicationStatus::Viewed->value, ApplicationStatus::Accepted->value, ApplicationStatus::Rejected->value],
            fn (string $status): bool => $this->canTransitionTo($status)
        ));
    }

    /**
     * Chỉ được rút khi nhà tuyển dụng chưa xem hồ sơ.
     */
    public function canWithdraw(): bool
    {
        return $this->statusEnum() === ApplicationStatus::Submitted;
    }

    /**
     * Ẩn SĐT/Email ứng viên cho đến khi nhà tuyển dụng xử lý hồ sơ.
     */
    public function isContactVisible(): bool
    {
        return $this->statusEnum()?->isContactVisible() ?? false;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->statusEnum()?->label() ?? (string) $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return $this->statusEnum()?->color() ?? 'badge-gray';
    }
}

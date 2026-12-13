<?php

namespace App\Enums;

/**
 * Trạng thái hồ sơ ứng tuyển.
 * Quy trình chỉ đi tiếp: Đã nộp -> NTD đã xem -> Mời phỏng vấn -> Trúng tuyển / Chưa phù hợp.
 * Ứng viên có thể rút hồ sơ khi nhà tuyển dụng chưa xem.
 */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Viewed = 'viewed';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /**
     * Thứ tự bước trong quy trình (số càng lớn càng về sau).
     */
    public function step(): int
    {
        return match ($this) {
            self::Submitted => 0,
            self::Viewed => 1,
            self::Interview => 2,
            self::Accepted, self::Rejected, self::Withdrawn => 3,
        };
    }

    /**
     * Trạng thái cuối: đã có kết quả hoặc đã rút, không đổi được nữa.
     */
    public function isFinal(): bool
    {
        return $this->step() === 3;
    }

    /**
     * Nhà tuyển dụng đã xử lý hồ sơ thì mới được thấy email và số điện thoại ứng viên.
     */
    public function isContactVisible(): bool
    {
        return in_array($this, [self::Viewed, self::Interview, self::Accepted], true);
    }

    /**
     * Hồ sơ còn hiệu lực (đang chờ hoặc đang xử lý).
     *
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::Submitted->value, self::Viewed->value, self::Interview->value];
    }

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Đã nộp hồ sơ',
            self::Viewed => 'NTD đã xem',
            self::Interview => 'Mời phỏng vấn',
            self::Accepted => 'Đã trúng tuyển',
            self::Rejected => 'Chưa phù hợp',
            self::Withdrawn => 'Đã rút hồ sơ',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'badge-blue',
            self::Viewed => 'badge-purple',
            self::Interview => 'badge-amber',
            self::Accepted => 'badge-emerald',
            self::Rejected => 'badge-rose',
            self::Withdrawn => 'badge-gray',
        };
    }
}

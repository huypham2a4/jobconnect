<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPost extends Model
{
    use HasFactory;

    protected $table = 'job_posts';

    /** Hình thức tuyển dụng (loại hợp đồng). */
    public const TYPES = [
        'full-time' => 'Toàn thời gian',
        'part-time' => 'Bán thời gian',
        'internship' => 'Thực tập',
    ];

    /** Mô hình làm việc (nơi làm việc), độc lập với hình thức tuyển dụng. */
    public const WORK_MODES = [
        'onsite' => 'Tại văn phòng',
        'remote' => 'Từ xa',
        'hybrid' => 'Kết hợp',
    ];

    /** Một tin chỉ được mở nhận hồ sơ tối đa bấy nhiêu ngày tính từ hôm nay (áp dụng cả khi tạo, sửa và gia hạn). */
    public const MAX_OPEN_DAYS = 60;

    /** Các trường cốt lõi bị khóa khi tin đã có ứng viên nộp hồ sơ (ứng viên đã nộp theo nội dung này). */
    public const LOCKED_FIELDS_WHEN_HAS_APPLICANTS = ['title', 'category_id', 'location_id', 'type', 'work_mode', 'experience_level'];

    protected $fillable = [
        'company_id',
        'category_id',
        'location_id',
        'title',
        'slug',
        'description',
        'requirements',
        'benefits',
        'salary_min',
        'salary_max',
        'salary_negotiable',
        'type',
        'work_mode',
        'experience_level',
        'status',
        'rejection_note',
        'is_featured',
        'deadline',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'salary_negotiable' => 'boolean',
            'is_featured' => 'boolean',
            'deadline' => 'date',
            'views_count' => 'integer',
        ];
    }

    // Scopes
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where('deadline', '>=', now()->toDateString());
    }

    /**
     * Tin hiển thị công khai: đã duyệt, còn hạn, doanh nghiệp đã xác thực và tài khoản nhà tuyển dụng không bị khóa.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->approved()->notExpired()->whereHas('company', function (Builder $company): void {
            $company->where('is_verified', true)
                ->whereHas('user', fn (Builder $user) => $user->where('is_active', true));
        });
    }

    public function isPubliclyVisible(): bool
    {
        $this->loadMissing('company.user');

        return $this->status === 'approved'
            && ! $this->is_expired
            && $this->company?->is_verified
            && $this->company->user?->is_active;
    }

    public static function maxDeadline(): Carbon
    {
        return Carbon::today()->addDays(self::MAX_OPEN_DAYS);
    }

    /**
     * Tin đã có hồ sơ còn hiệu lực (không tính hồ sơ đã rút).
     */
    public function hasActiveApplicants(): bool
    {
        return $this->applications()->where('status', '!=', ApplicationStatus::Withdrawn->value)->exists();
    }

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_post_skill');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    // Accessors
    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? self::WORK_MODES[$this->type] ?? (string) $this->type;
    }

    public function getWorkModeLabelAttribute(): string
    {
        return self::WORK_MODES[$this->work_mode ?? 'onsite'] ?? (string) $this->work_mode;
    }

    public function getSalaryTextAttribute(): string
    {
        if ($this->salary_negotiable || (! $this->salary_min && ! $this->salary_max)) {
            return 'Thỏa thuận';
        }

        if ($this->salary_min && $this->salary_max) {
            $min = round($this->salary_min / 1000000);
            $max = round($this->salary_max / 1000000);

            return "{$min} - {$max} Triệu";
        }

        if ($this->salary_min) {
            $min = round($this->salary_min / 1000000);

            return "Từ {$min} Triệu";
        }

        $max = round($this->salary_max / 1000000);

        return "Lên đến {$max} Triệu";
    }

    public function getDaysLeftTextAttribute(): string
    {
        if (! $this->deadline) {
            return '';
        }

        $today = Carbon::today();
        $deadline = Carbon::parse($this->deadline)->startOfDay();

        if ($today->gt($deadline)) {
            return 'Đã hết hạn';
        }

        $days = $today->diffInDays($deadline);
        if ($days === 0) {
            return 'Hạn chót hôm nay';
        }

        return "Còn {$days} ngày";
    }

    public function getIsExpiredAttribute(): bool
    {
        if (! $this->deadline) {
            return false;
        }

        return Carbon::today()->gt(Carbon::parse($this->deadline));
    }
}

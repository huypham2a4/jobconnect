<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cv extends Model
{
    use HasFactory;

    /**
     * CV chứa thông tin cá nhân: lưu ở disk riêng tư (storage/app/private), chỉ tải qua route có kiểm tra quyền.
     */
    public const DISK = 'local';

    /**
     * Giá trị file_type của CV tạo trên JobConnect: nội dung nằm trong cột content, không có tệp.
     */
    public const TYPE_ONLINE = 'online';

    protected $fillable = [
        'user_id',
        'title',
        'file_path',
        'file_type',
        'content',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_primary' => 'boolean',
            'detected_skill_ids' => 'array',
            'skills_scanned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * CV được tạo bằng trình tạo CV trên JobConnect (không phải tệp tải lên).
     */
    public function isOnline(): bool
    {
        return $this->file_type === self::TYPE_ONLINE;
    }

    /**
     * Kỹ năng hệ thống đọc được từ nội dung tệp CV (rỗng nếu chưa quét hoặc không tìm thấy).
     *
     * @return Collection<int, Skill>
     */
    public function detectedSkills(): Collection
    {
        $ids = $this->detected_skill_ids ?? [];

        return $ids === [] ? new Collection : Skill::whereIn('id', $ids)->orderBy('name')->get();
    }
}

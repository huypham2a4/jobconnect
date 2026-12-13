<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interview extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'interview_date',
        'interview_type',
        'location_or_link',
        'note',
        'status',
        'candidate_response',
        'candidate_note',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'interview_date' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    /**
     * Ứng viên chỉ phản hồi được lịch còn hiệu lực và chưa diễn ra.
     */
    public function canBeAnsweredByCandidate(): bool
    {
        return $this->status === 'scheduled' && $this->interview_date?->isFuture();
    }

    public function getCandidateResponseLabelAttribute(): string
    {
        return match ($this->candidate_response) {
            'confirmed' => 'Ứng viên đã xác nhận tham gia',
            'reschedule' => 'Ứng viên xin đổi lịch',
            'declined' => 'Ứng viên từ chối phỏng vấn',
            default => 'Chờ ứng viên xác nhận',
        };
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}

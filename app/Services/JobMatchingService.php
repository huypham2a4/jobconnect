<?php

namespace App\Services;

use App\Models\Cv;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tính độ phù hợp kỹ năng giữa ứng viên và tin tuyển dụng.
 *
 * Kỹ năng của ứng viên = kỹ năng tự khai trong hồ sơ + kỹ năng hệ thống đọc được từ tệp CV
 * (CV nộp kèm hồ sơ, hoặc CV mặc định khi ứng viên đang xem tin).
 * Công thức: % phù hợp = số kỹ năng tin yêu cầu mà ứng viên có / tổng số kỹ năng tin yêu cầu × 100.
 */
class JobMatchingService
{
    public function __construct(protected CvSkillExtractor $cvSkills) {}

    /**
     * Calculate skill compatibility between a candidate and a job post.
     *
     * @return array{
     *     score: int|null,
     *     matched: Collection<int, Skill>,
     *     missing: Collection<int, Skill>,
     *     from_cv: Collection<int, Skill>,
     *     total_required: int,
     *     cv_title: string|null,
     *     tier: string,
     *     tier_class: string
     * }
     */
    public function analyze(User $candidate, JobPost $job, ?Cv $cv = null): array
    {
        $candidateSkills = $candidate->relationLoaded('skills')
            ? $candidate->skills
            : $candidate->skills()->get();

        $jobSkills = $job->relationLoaded('skills')
            ? $job->skills
            : $job->skills()->get();

        $profileSkillIds = $candidateSkills->pluck('id')->map(fn ($id): int => (int) $id)->flip();
        $cvSkillIds = collect($cv ? $this->cvSkills->skillIdsFor($cv) : [])->flip();
        $hasSkill = fn (Skill $skill): bool => $profileSkillIds->has($skill->id) || $cvSkillIds->has($skill->id);
        $totalRequired = $jobSkills->count();

        if ($totalRequired === 0) {
            // Tin không nêu kỹ năng cụ thể thì không có cơ sở chấm điểm -> không hiển thị phần trăm.
            return [
                'score' => null,
                'matched' => collect(),
                'missing' => collect(),
                'from_cv' => collect(),
                'total_required' => 0,
                'cv_title' => $cv?->title,
                'tier' => 'Tin không yêu cầu kỹ năng cụ thể',
                'tier_class' => 'match-badge--soft',
            ];
        }

        $matched = $jobSkills->filter($hasSkill)->values();
        $missing = $jobSkills->reject($hasSkill)->values();
        // Kỹ năng chỉ có trong CV, ứng viên chưa khai trong hồ sơ: hiển thị riêng để minh bạch nguồn gốc.
        $fromCv = $matched->reject(fn (Skill $skill): bool => $profileSkillIds->has($skill->id))->values();
        $score = (int) round(($matched->count() / $totalRequired) * 100);

        [$tier, $tierClass] = match (true) {
            $score >= 75 => ['Rất phù hợp', 'match-badge--high'],
            $score >= 45 => ['Phù hợp', 'match-badge--mid'],
            $score > 0 => ['Có liên quan', 'match-badge--soft'],
            default => ['Cần bổ sung kỹ năng', 'match-badge--low'],
        };

        return [
            'score' => $score,
            'matched' => $matched,
            'missing' => $missing,
            'from_cv' => $fromCv,
            'total_required' => $totalRequired,
            'cv_title' => $cv?->title,
            'tier' => $tier,
            'tier_class' => $tierClass,
        ];
    }

    /**
     * Recommend top active job posts ranked by candidate skill match (hồ sơ + CV mặc định).
     *
     * @return Collection<int, array{job: JobPost, analysis: array}>
     */
    public function recommendForCandidate(User $candidate, int $limit = 4): Collection
    {
        $candidate->loadMissing(['skills', 'primaryCv']);
        $primaryCv = $candidate->primaryCv;

        $candidateSkillIds = $candidate->skills->pluck('id')
            ->merge($primaryCv ? $this->cvSkills->skillIdsFor($primaryCv) : [])
            ->unique()
            ->all();

        if ($candidateSkillIds === []) {
            return collect();
        }

        $jobs = JobPost::with(['company.user', 'category', 'location', 'skills'])
            ->active()
            ->whereHas('skills', fn ($q) => $q->whereIn('skills.id', $candidateSkillIds))
            ->latest()
            ->take(40)
            ->get();

        return $jobs->map(fn (JobPost $job) => [
            'job' => $job,
            'analysis' => $this->analyze($candidate, $job, $primaryCv),
        ])
            ->filter(fn (array $item) => $item['analysis']['matched']->isNotEmpty())
            ->sortByDesc(fn (array $item) => ($item['analysis']['score'] * 1000) + ($item['job']->is_featured ? 100 : 0) + $item['analysis']['matched']->count())
            ->take($limit)
            ->values();
    }
}

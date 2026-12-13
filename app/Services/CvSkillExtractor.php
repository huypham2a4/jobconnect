<?php

namespace App\Services;

use App\Models\Cv;
use App\Models\Skill;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;
use ZipArchive;

/**
 * Đọc nội dung tệp CV (PDF, DOCX) và tìm các kỹ năng có trong hệ thống.
 *
 * Dùng được cho mọi CV dạng chữ: CV tự làm, xuất từ TopCV, Canva, Word...
 * CV dạng ảnh scan (không có lớp chữ) sẽ không đọc được và trả về danh sách rỗng.
 */
class CvSkillExtractor
{
    /** Giới hạn số ký tự đọc từ một CV để tránh tệp bất thường làm chậm hệ thống. */
    public const MAX_TEXT_LENGTH = 200000;

    /**
     * Danh sách id kỹ năng tìm thấy trong CV. CV chưa quét thì quét ngay và lưu kết quả.
     *
     * @return array<int, int>
     */
    public function skillIdsFor(Cv $cv): array
    {
        if ($cv->skills_scanned_at === null) {
            return $this->scan($cv);
        }

        return array_map('intval', $cv->detected_skill_ids ?? []);
    }

    /**
     * Quét lại tệp CV và lưu danh sách kỹ năng tìm thấy.
     *
     * @return array<int, int>
     */
    public function scan(Cv $cv): array
    {
        $skillIds = $this->detectSkillIds($this->extractText($cv), Skill::all());

        $cv->forceFill([
            'detected_skill_ids' => $skillIds,
            'skills_scanned_at' => now(),
        ])->saveQuietly();

        return $skillIds;
    }

    /**
     * Lấy toàn bộ chữ trong tệp CV. Tệp lỗi hoặc định dạng không hỗ trợ trả về chuỗi rỗng.
     */
    public function extractText(Cv $cv): string
    {
        if ($cv->isOnline()) {
            return mb_substr(implode("\n", Arr::flatten(Arr::except($cv->content ?? [], ['theme', 'photo']))), 0, self::MAX_TEXT_LENGTH);
        }

        $disk = Storage::disk(Cv::DISK);

        if (! $cv->file_path || ! $disk->exists($cv->file_path)) {
            return '';
        }

        $extension = strtolower($cv->file_type ?: pathinfo($cv->file_path, PATHINFO_EXTENSION));

        try {
            $text = match ($extension) {
                'pdf' => (new PdfParser)->parseContent($disk->get($cv->file_path))->getText(),
                'docx' => $this->extractDocxText($disk->path($cv->file_path)),
                default => '',
            };
        } catch (Throwable $exception) {
            Log::info('Không đọc được nội dung CV', ['cv_id' => $cv->id, 'error' => $exception->getMessage()]);

            return '';
        }

        return mb_substr($text, 0, self::MAX_TEXT_LENGTH);
    }

    /**
     * Tìm kỹ năng xuất hiện trong đoạn chữ (không phân biệt hoa thường, dấu tiếng Việt).
     *
     * @param  Collection<int, Skill>  $skills
     * @return array<int, int>
     */
    public function detectSkillIds(string $text, Collection $skills): array
    {
        $haystack = ' '.self::normalize($text).' ';

        if (trim($haystack) === '') {
            return [];
        }

        return $skills
            ->filter(fn (Skill $skill): bool => collect($this->keywordsFor($skill))
                ->contains(fn (string $keyword): bool => $this->containsKeyword($haystack, $keyword)))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Các cách viết của một kỹ năng: tên gốc, tên bỏ số phiên bản và từ đồng nghĩa trong config/skill_aliases.php.
     *
     * @return array<int, string>
     */
    public function keywordsFor(Skill $skill): array
    {
        $name = self::normalize($skill->name);
        $withoutVersion = trim(preg_replace('/\s+\d+(\.\d+)*$/', '', $name));

        return collect([$name, $withoutVersion, ...config('skill_aliases.'.$skill->slug, [])])
            ->map(fn (string $keyword): string => self::normalize($keyword))
            ->filter(fn (string $keyword): bool => mb_strlen($keyword) >= 2)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Chuẩn hóa chữ để so khớp: bỏ dấu tiếng Việt, chữ thường, gộp khoảng trắng.
     */
    public static function normalize(string $text): string
    {
        $text = str_replace(['đ', 'Đ'], 'd', $text);
        $text = Str::lower(Str::ascii($text));

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /**
     * Từ khóa phải đứng riêng (không dính chữ/số hai bên): "git" khớp "Git, Docker" nhưng không khớp "digital".
     */
    protected function containsKeyword(string $haystack, string $keyword): bool
    {
        $pattern = '/(?<![a-z0-9])'.preg_quote($keyword, '/').'(?![a-z0-9])/';

        return preg_match($pattern, $haystack) === 1;
    }

    protected function extractDocxText(string $path): string
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return '';
        }

        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        // Mỗi đoạn văn/ô bảng/ngắt dòng thành khoảng trắng để các từ không dính nhau.
        $xml = preg_replace('#</w:p>|</w:tc>|<w:br\s*/>|<w:tab\s*/>#', ' ', $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}

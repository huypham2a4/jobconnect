<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Cv;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use App\Services\CvSkillExtractor;
use App\Services\JobMatchingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * Đọc kỹ năng từ nội dung CV (PDF/DOCX, kể cả CV xuất từ TopCV, Canva) và dùng để tính % phù hợp.
 */
class CvSkillExtractionTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    private User $employer;

    private JobPost $job;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        // Ứng viên mới, chưa khai kỹ năng nào trong hồ sơ: mọi kỹ năng chỉ có thể đến từ CV.
        $this->candidate = User::factory()->create(['role' => 'candidate', 'is_active' => true]);
        $this->employer = User::where('email', 'fpt@jobconnect.vn')->firstOrFail();
        $this->job = JobPost::active()->where('company_id', $this->employer->company->id)->firstOrFail();
        $this->job->skills()->sync($this->skillIds(['PHP', 'Laravel 12', 'MySQL', 'Docker']));
    }

    /**
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    private function skillIds(array $names): array
    {
        return Skill::whereIn('name', $names)->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
    }

    private function fixturePdf(): UploadedFile
    {
        // CV mẫu có mục "KỸ NĂNG: PHP, Laravel, MySQL, Git".
        return new UploadedFile(database_path('seeders/fixtures/sample_cv_nguyen_van_an.pdf'), 'CV-TopCV-Nguyen-Van-An.pdf', 'application/pdf', null, true);
    }

    private function makeDocx(string $text): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cv').'.docx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $paragraphs = collect(explode("\n", $text))
            ->map(fn (string $line): string => '<w:p><w:r><w:t>'.htmlspecialchars($line, ENT_XML1).'</w:t></w:r></w:p>')
            ->join('');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$paragraphs.'</w:body></w:document>');
        $zip->close();

        return new UploadedFile($path, 'CV-Canva.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    public function test_detects_skills_with_aliases_versions_and_vietnamese_accents(): void
    {
        $extractor = app(CvSkillExtractor::class);
        $text = "KỸ NĂNG\nLaravel 11, React.js, GitHub, Vue 3\nKinh nghiệm KẾ TOÁN THUẾ, chứng chỉ IELTS 7.0";

        $found = $extractor->detectSkillIds($text, Skill::all());
        sort($found);

        $this->assertSame($this->skillIds(['Laravel 12', 'ReactJS', 'Git', 'Vue.js', 'Kế toán thuế']), $found);
    }

    public function test_keywords_must_stand_alone_to_avoid_false_positives(): void
    {
        $extractor = app(CvSkillExtractor::class);

        // "digital" chứa "git", "phpMyAdmin"/"sphp" không phải PHP đứng riêng, "TS." là viết tắt Tiến sĩ.
        $found = $extractor->detectSkillIds('Digital marketing, phpmyadmin, sphpx, TS. Nguyễn Văn B', Skill::all());

        $this->assertSame([], $found);
    }

    public function test_uploading_pdf_cv_reads_skills_from_file_content(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV xuất từ TopCV', 'cv_file' => $this->fixturePdf()])
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'đọc được 4 kỹ năng'));

        $cv = Cv::where('user_id', $this->candidate->id)->firstOrFail();
        $detected = $cv->detected_skill_ids;
        sort($detected);

        $this->assertSame($this->skillIds(['PHP', 'Laravel 12', 'MySQL', 'Git']), $detected);
        $this->assertNotNull($cv->skills_scanned_at);

        $this->get(route('candidate.cvs'))->assertOk()
            ->assertSee('Kỹ năng đọc được từ CV (4)')
            ->assertSee('Thêm kỹ năng còn thiếu vào hồ sơ');
    }

    public function test_uploading_docx_cv_reads_skills(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV Canva', 'cv_file' => $this->makeDocx("Kỹ năng chuyên môn\nPython, Docker\nAmazon Web Services")])
            ->assertSessionHas('success');

        $detected = Cv::where('user_id', $this->candidate->id)->firstOrFail()->detected_skill_ids;
        sort($detected);

        $this->assertSame($this->skillIds(['Python', 'Docker', 'AWS']), $detected);
    }

    public function test_broken_file_does_not_crash_and_finds_no_skills(): void
    {
        $broken = UploadedFile::fake()->createWithContent('cv-hong.pdf', '%PDF-1.4 tệp bị hỏng');

        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV hỏng', 'cv_file' => $broken])
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'Chưa tìm thấy kỹ năng'));

        $cv = Cv::where('user_id', $this->candidate->id)->firstOrFail();
        $this->assertSame([], $cv->detected_skill_ids);
        $this->get(route('candidate.cvs'))->assertOk()->assertSee('Chưa đọc được kỹ năng nào từ CV này');
    }

    public function test_match_score_uses_skills_from_submitted_cv_even_with_empty_profile(): void
    {
        $this->actingAs($this->candidate)->post(route('jobs.apply', $this->job->id), [
            'cv_option' => 'new',
            'cv_file' => $this->fixturePdf(),
        ])->assertSessionHas('success');

        $application = Application::where('user_id', $this->candidate->id)->with(['cv', 'user', 'jobPost'])->firstOrFail();
        $analysis = app(JobMatchingService::class)->analyze($application->user, $application->jobPost, $application->cv);

        // Tin yêu cầu PHP, Laravel 12, MySQL, Docker; CV có PHP, Laravel, MySQL => 3/4 = 75%.
        $this->assertSame(75, $analysis['score']);
        $this->assertSame('Rất phù hợp', $analysis['tier']);
        $this->assertSame(['Docker'], $analysis['missing']->pluck('name')->all());
        $this->assertCount(3, $analysis['from_cv']);

        // Không có CV thì hồ sơ trống => 0%.
        $this->assertSame(0, app(JobMatchingService::class)->analyze($application->user, $application->jobPost)['score']);

        $this->actingAs($this->employer)
            ->get(route('employer.applications', ['job_id' => $this->job->id]))
            ->assertOk()
            ->assertSee('Khớp 75% kỹ năng')
            ->assertSee('+3 từ CV');
    }

    public function test_job_detail_uses_primary_cv_and_explains_source(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV TopCV', 'cv_file' => $this->fixturePdf()]);

        $this->get(route('jobs.show', $this->job->id))
            ->assertOk()
            ->assertSee('Độ phù hợp kỹ năng: <strong>75%</strong>', false)
            ->assertSee('kỹ năng đọc được từ CV mặc định');
    }

    public function test_candidate_can_add_cv_skills_to_profile_but_not_from_others_cv(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV TopCV', 'cv_file' => $this->fixturePdf()]);
        $cv = Cv::where('user_id', $this->candidate->id)->firstOrFail();

        $this->post(route('candidate.cvs.skills', $cv->id))
            ->assertSessionHas('success', 'Đã thêm 4 kỹ năng từ CV vào hồ sơ của bạn.');
        $this->assertSame($this->skillIds(['PHP', 'Laravel 12', 'MySQL', 'Git']), $this->candidate->skills()->pluck('skills.id')->map(fn ($id): int => (int) $id)->sort()->values()->all());

        $this->post(route('candidate.cvs.skills', $cv->id))
            ->assertSessionHas('success', 'Các kỹ năng trong CV đều đã có trong hồ sơ của bạn.');

        $otherCv = Cv::where('user_id', '!=', $this->candidate->id)->firstOrFail();
        $this->post(route('candidate.cvs.skills', $otherCv->id))->assertNotFound();
    }

    public function test_recommendations_include_jobs_matching_primary_cv_skills(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.store'), ['title' => 'CV TopCV', 'cv_file' => $this->fixturePdf()]);

        $recommended = app(JobMatchingService::class)->recommendForCandidate($this->candidate->fresh(), 10);

        $this->assertTrue($recommended->contains(fn (array $item): bool => $item['job']->is($this->job)));
    }
}

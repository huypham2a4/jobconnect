<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Cv;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Trình tạo CV online: ứng viên tự điền CV trên JobConnect, dùng để ứng tuyển như CV tải lên.
 */
class OnlineCvBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->candidate = User::factory()->create(['role' => 'candidate', 'is_active' => true, 'name' => 'Trần Minh Khoa', 'phone' => '0911222333']);
        $this->employer = User::where('email', 'fpt@jobconnect.vn')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cvPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'CV Backend 2026',
            'theme' => 'green',
            'full_name' => 'Trần Minh Khoa',
            'headline' => 'Lập trình viên Backend',
            'email' => 'khoa@example.com',
            'phone' => '0911222333',
            'objective' => 'Trở thành kỹ sư backend vững nghề.',
            'skills' => "PHP, Laravel\nMySQL",
            'experiences' => [
                ['organization' => 'Công ty ABC', 'role' => 'Thực tập sinh', 'period' => '06/2025 - 12/2025', 'description' => 'Viết API bằng Laravel.'],
                ['organization' => '', 'role' => '', 'period' => '', 'description' => ''],
            ],
            'educations' => [
                ['organization' => 'Đại học Công Thương', 'role' => 'Công nghệ thông tin', 'period' => '2022 - 2026', 'description' => ''],
            ],
            'projects' => [],
        ], $overrides);
    }

    private function createOnlineCv(array $overrides = []): Cv
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.builder.store'), $this->cvPayload($overrides))
            ->assertRedirect(route('candidate.cvs'));

        return Cv::where('user_id', $this->candidate->id)->latest('id')->firstOrFail();
    }

    public function test_builder_form_is_prefilled_from_the_candidate_profile(): void
    {
        $this->actingAs($this->candidate)
            ->get(route('candidate.cvs.builder.create'))
            ->assertOk()
            ->assertSee('Tạo CV Online')
            ->assertSee('Trần Minh Khoa')
            ->assertSee('0911222333');
    }

    public function test_candidate_creates_an_online_cv_and_skills_are_detected(): void
    {
        $cv = $this->createOnlineCv();

        $this->assertTrue($cv->isOnline());
        $this->assertNull($cv->file_path);
        $this->assertTrue($cv->is_primary, 'CV đầu tiên được đặt làm mặc định.');
        $this->assertSame('green', $cv->content['theme']);
        $this->assertCount(1, $cv->content['experiences'], 'Dòng kinh nghiệm để trống bị bỏ qua.');
        $this->assertSame([], $cv->content['projects']);

        $expected = Skill::whereIn('name', ['PHP', 'Laravel 12', 'MySQL'])->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $this->assertEqualsCanonicalizing($expected, $cv->fresh()->detected_skill_ids);

        $this->get(route('candidate.cvs'))->assertOk()->assertSee('CV Backend 2026')->assertSee('Sửa nội dung');
    }

    public function test_online_cv_is_rendered_with_escaped_content(): void
    {
        $cv = $this->createOnlineCv(['objective' => '<script>alert(1)</script>']);

        $this->get(route('cvs.download', $cv->id))
            ->assertOk()
            ->assertSee('Trần Minh Khoa')
            ->assertSee('Công ty ABC')
            ->assertSee('In / Lưu PDF')
            ->assertSee('#059669', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_validation_requires_a_name_and_a_company_for_filled_experience_rows(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.builder.store'), $this->cvPayload([
                'full_name' => '',
                'experiences' => [['organization' => '', 'role' => 'Nhân viên', 'period' => '', 'description' => '']],
                'theme' => 'rainbow',
            ]))
            ->assertSessionHasErrors(['full_name', 'experiences.0.organization', 'theme']);

        $this->assertSame(0, Cv::where('user_id', $this->candidate->id)->count());
    }

    public function test_candidate_updates_an_unused_online_cv(): void
    {
        $cv = $this->createOnlineCv();

        $this->get(route('candidate.cvs.builder.edit', $cv->id))->assertOk()->assertSee('Lưu thay đổi');
        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload(['title' => 'CV đã sửa', 'headline' => 'Kỹ sư phần mềm']))
            ->assertRedirect(route('candidate.cvs'));

        $cv->refresh();
        $this->assertSame('CV đã sửa', $cv->title);
        $this->assertSame('Kỹ sư phần mềm', $cv->content['headline']);
    }

    public function test_cv_used_for_an_application_cannot_be_edited_in_place_but_can_be_saved_as_new(): void
    {
        $cv = $this->createOnlineCv();
        $job = JobPost::active()->where('company_id', $this->employer->company->id)->firstOrFail();
        $this->post(route('jobs.apply', $job->id), ['cv_option' => 'existing', 'existing_cv_id' => $cv->id])->assertSessionHas('success');

        $this->get(route('candidate.cvs.builder.edit', $cv->id))->assertOk()->assertSee('Lưu thành CV mới');
        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload(['headline' => 'Đổi sau khi nộp']))->assertSessionHas('error');
        $this->assertSame('Lập trình viên Backend', $cv->fresh()->content['headline']);

        $this->post(route('candidate.cvs.builder.store'), $this->cvPayload(['title' => 'Bản mới', 'headline' => 'Đổi sau khi nộp']))->assertRedirect();
        $this->assertSame(2, Cv::where('user_id', $this->candidate->id)->count());
    }

    public function test_employer_receiving_the_application_can_view_it_and_it_is_marked_viewed(): void
    {
        $cv = $this->createOnlineCv();
        $job = JobPost::active()->where('company_id', $this->employer->company->id)->firstOrFail();
        $this->post(route('jobs.apply', $job->id), ['cv_option' => 'existing', 'existing_cv_id' => $cv->id]);
        $application = Application::where('cv_id', $cv->id)->firstOrFail();

        $this->actingAs($this->employer)
            ->get(route('cvs.download', $cv->id))
            ->assertOk()
            ->assertSee('Trần Minh Khoa')
            ->assertDontSee('Sửa nội dung');
        $this->assertSame('viewed', $application->fresh()->status->value ?? $application->fresh()->status);

        $otherEmployer = User::where('role', 'employer')->whereKeyNot($this->employer->id)->firstOrFail();
        $this->actingAs($otherEmployer)->get(route('cvs.download', $cv->id))->assertForbidden();
    }

    public function test_other_candidates_cannot_edit_and_uploaded_cvs_have_no_builder(): void
    {
        $cv = $this->createOnlineCv();
        $other = User::factory()->create(['role' => 'candidate', 'is_active' => true]);

        $this->actingAs($other)->get(route('candidate.cvs.builder.edit', $cv->id))->assertNotFound();
        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload())->assertNotFound();
        $this->get(route('candidate.cvs.builder.create', ['from' => $cv->id]))->assertNotFound();

        $uploaded = Cv::create(['user_id' => $other->id, 'title' => 'CV tệp', 'file_path' => 'cvs/x.pdf', 'file_type' => 'pdf']);
        $this->get(route('candidate.cvs.builder.edit', $uploaded->id))->assertNotFound();
    }

    public function test_online_cv_can_be_copied_and_deleted(): void
    {
        $cv = $this->createOnlineCv();

        $this->get(route('candidate.cvs.builder.create', ['from' => $cv->id]))->assertOk()->assertSee('Bản sao - CV Backend 2026')->assertSee('Công ty ABC');

        $this->delete(route('candidate.cvs.delete', $cv->id))->assertSessionHas('success');
        $this->assertModelMissing($cv);
    }

    public function test_photo_is_cropped_stored_privately_and_embedded_in_the_cv(): void
    {
        $cv = $this->createOnlineCv(['photo' => UploadedFile::fake()->image('chan-dung.png', 900, 600)]);
        $path = $cv->content['photo'];

        Storage::disk(Cv::DISK)->assertExists($path);
        $this->assertStringStartsWith('cvs/photos/', $path);
        [$width, $height] = getimagesizefromstring(Storage::disk(Cv::DISK)->get($path));
        $this->assertSame([400, 400], [$width, $height]);

        $this->get(route('cvs.download', $cv->id))->assertOk()->assertSee('data:image/jpeg;base64,', false);
        $this->get(route('candidate.cvs.builder.edit', $cv->id))->assertOk()->assertSee('Bỏ ảnh khỏi CV');
    }

    public function test_photo_can_be_replaced_or_removed_and_old_files_are_deleted(): void
    {
        $cv = $this->createOnlineCv(['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
        $first = $cv->content['photo'];

        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload())->assertRedirect();
        $this->assertSame($first, $cv->fresh()->content['photo'], 'Không chọn ảnh mới thì giữ ảnh cũ.');

        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload(['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)]))->assertRedirect();
        $second = $cv->fresh()->content['photo'];
        $this->assertNotSame($first, $second);
        Storage::disk(Cv::DISK)->assertMissing($first);

        $this->put(route('candidate.cvs.builder.update', $cv->id), $this->cvPayload(['remove_photo' => '1']))->assertRedirect();
        $this->assertArrayNotHasKey('photo', $cv->fresh()->content);
        Storage::disk(Cv::DISK)->assertMissing($second);
    }

    public function test_copied_cv_gets_its_own_photo_file_and_deleting_a_cv_removes_its_photo(): void
    {
        $original = $this->createOnlineCv(['photo' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
        $copy = $this->createOnlineCv(['title' => 'Bản sao', 'source_cv_id' => $original->id]);

        $this->assertNotSame($original->content['photo'], $copy->content['photo']);
        Storage::disk(Cv::DISK)->assertExists($copy->content['photo']);

        $this->delete(route('candidate.cvs.delete', $original->id))->assertSessionHas('success');
        Storage::disk(Cv::DISK)->assertMissing($original->content['photo']);
        Storage::disk(Cv::DISK)->assertExists($copy->content['photo']);
    }

    public function test_photo_must_be_an_image_and_a_foreign_source_cv_is_rejected(): void
    {
        $this->actingAs($this->candidate)
            ->post(route('candidate.cvs.builder.store'), $this->cvPayload(['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('photo');

        $foreign = Cv::create(['user_id' => User::factory()->create()->id, 'title' => 'Khác', 'file_type' => Cv::TYPE_ONLINE, 'content' => ['full_name' => 'X']]);
        $this->post(route('candidate.cvs.builder.store'), $this->cvPayload(['source_cv_id' => $foreign->id]))->assertNotFound();
        $this->assertSame(0, Cv::where('user_id', $this->candidate->id)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\Interview;
use App\Models\JobPost;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Các quy tắc nghiệp vụ bổ sung trong đợt rà soát ngày 10/12/2026.
 */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    private User $employer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->candidate = User::where('email', 'ungvien@jobconnect.vn')->firstOrFail();
        $this->employer = User::where('email', 'fpt@jobconnect.vn')->firstOrFail();
        $this->admin = User::where('role', 'admin')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function jobData(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Tin quy tắc nghiệp vụ',
            'category_id' => Category::firstOrFail()->id,
            'location_id' => JobPost::firstOrFail()->location_id,
            'type' => 'full-time',
            'work_mode' => 'onsite',
            'experience_level' => 'junior',
            'salary_min' => 10,
            'salary_max' => 20,
            'description' => 'Mô tả công việc đủ dài để vượt qua kiểm tra tối thiểu ba mươi ký tự.',
            'deadline' => now()->addDays(10)->toDateString(),
        ], $overrides);
    }

    private function createApprovedJob(string $title, array $overrides = []): JobPost
    {
        $this->actingAs($this->employer)->post(route('employer.jobs.store'), $this->jobData(['title' => $title] + $overrides))->assertSessionHas('success');
        $job = JobPost::where('title', $title)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.jobs.approve', $job->id))->assertSessionHas('success');

        return $job->fresh();
    }

    private function applyTo(JobPost $job): Application
    {
        $this->actingAs($this->candidate)->post(route('jobs.apply', $job->id), [
            'cv_option' => 'existing',
            'existing_cv_id' => $this->candidate->primaryCv->id,
        ])->assertSessionHas('success');

        return Application::where('job_post_id', $job->id)->where('user_id', $this->candidate->id)->latest('id')->firstOrFail();
    }

    public function test_locked_employer_jobs_and_company_are_hidden_and_cannot_receive_applications(): void
    {
        $job = $this->createApprovedJob('Tin của NTD bị khóa');
        $company = $this->employer->company;

        $this->actingAs($this->admin)->post(route('admin.users.toggle', $this->employer->id))->assertSessionHas('success');

        $this->assertFalse(JobPost::active()->whereKey($job->id)->exists());
        $this->actingAs($this->candidate)->get(route('jobs.show', $job->id))->assertNotFound();
        $this->actingAs($this->candidate)->post(route('jobs.apply', $job->id), [
            'cv_option' => 'existing',
            'existing_cv_id' => $this->candidate->primaryCv->id,
        ])->assertNotFound();
        $this->get(route('companies.show', $company->slug))->assertNotFound();
        $this->get(route('companies.index'))->assertDontSee($company->name);
    }

    public function test_unverified_company_cannot_get_jobs_approved_and_verification_requires_tax_code(): void
    {
        $company = $this->employer->company;
        $company->update(['is_verified' => false, 'tax_code' => null]);

        $this->actingAs($this->employer)->post(route('employer.jobs.store'), $this->jobData(['title' => 'Tin DN chưa xác thực']))->assertSessionHas('success');
        $job = JobPost::where('title', 'Tin DN chưa xác thực')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.jobs.approve', $job->id))->assertSessionHas('error');
        $this->assertSame('pending', $job->fresh()->status);

        $this->post(route('admin.users.verify-company', $company->id))->assertSessionHas('error');
        $this->assertFalse($company->fresh()->is_verified);

        $this->actingAs($this->employer)->put(route('employer.company.update'), [
            'name' => $company->name, 'city' => $company->city, 'tax_code' => '12345',
        ])->assertSessionHasErrors('tax_code');
        $this->put(route('employer.company.update'), [
            'name' => $company->name, 'city' => $company->city, 'tax_code' => '0399999999',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('admin.users.verify-company', $company->id))->assertSessionHas('success');
        $this->assertTrue($company->fresh()->is_verified);
        $this->post(route('admin.jobs.approve', $job->id))->assertSessionHas('success');
        $this->assertTrue(JobPost::active()->whereKey($job->id)->exists());

        // Đổi tên sau khi xác thực -> phải xác thực lại, tin tạm ẩn.
        $this->actingAs($this->employer->fresh())->put(route('employer.company.update'), [
            'name' => 'Tên công ty mới', 'city' => $company->city, 'tax_code' => '0399999999',
        ])->assertSessionHas('success');
        $this->assertFalse($company->fresh()->is_verified);
        $this->assertFalse(JobPost::active()->whereKey($job->id)->exists());
    }

    public function test_application_status_only_moves_forward_and_final_results_close_interviews(): void
    {
        $job = $this->createApprovedJob('Tin quy trình hồ sơ');
        $application = $this->applyTo($job);

        $this->actingAs($this->employer)->post(route('employer.applications.invite', $application->id), [
            'interview_date' => now()->addDays(3)->format('Y-m-d H:i'),
            'interview_type' => 'online',
            'location_or_link' => 'https://meet.example/phong-1',
        ])->assertSessionHas('success');
        $this->assertSame('interview', $application->fresh()->status);

        $this->post(route('employer.applications.status', $application->id), ['status' => 'viewed'])->assertSessionHas('error');
        $this->assertSame('interview', $application->fresh()->status);

        $this->post(route('employer.applications.status', $application->id), ['status' => 'rejected'])->assertSessionHas('success');
        $this->assertSame('cancelled', Interview::where('application_id', $application->id)->value('status'));

        $this->post(route('employer.applications.status', $application->id), ['status' => 'accepted'])->assertSessionHas('error');
        $this->assertSame('rejected', $application->fresh()->status);
        $this->post(route('employer.applications.invite', $application->id), [
            'interview_date' => now()->addDays(4)->format('Y-m-d H:i'),
            'interview_type' => 'online',
            'location_or_link' => 'https://meet.example/phong-2',
        ])->assertSessionHas('error');
    }

    public function test_candidate_can_confirm_or_request_reschedule_and_new_schedule_resets_response(): void
    {
        $job = $this->createApprovedJob('Tin phản hồi phỏng vấn');
        $application = $this->applyTo($job);
        $invite = [
            'interview_date' => now()->addDays(3)->format('Y-m-d H:i'),
            'interview_type' => 'offline',
            'location_or_link' => 'Tầng 5, tòa nhà A',
        ];
        $this->actingAs($this->employer)->post(route('employer.applications.invite', $application->id), $invite)->assertSessionHas('success');

        $respond = route('candidate.applications.interview.respond', $application->id);
        $this->actingAs($this->candidate)->post($respond, ['response' => 'reschedule'])->assertSessionHasErrors('candidate_note');
        $this->post($respond, ['response' => 'reschedule', 'candidate_note' => 'Em bận thi, xin dời sang thứ Sáu'])->assertSessionHas('success');
        $interview = Interview::where('application_id', $application->id)->firstOrFail();
        $this->assertSame('reschedule', $interview->candidate_response);
        $this->assertSame('interview', $application->fresh()->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->employer->id, 'type' => 'interview_response']);

        $this->actingAs($this->employer)->get(route('employer.applications', ['job_id' => $job->id]))->assertSee('Em bận thi, xin dời sang thứ Sáu');

        $this->post(route('employer.applications.invite', $application->id), ['interview_date' => now()->addDays(5)->format('Y-m-d H:i')] + $invite)->assertSessionHas('success');
        $this->assertNull($interview->fresh()->candidate_response);

        $this->actingAs($this->candidate)->post($respond, ['response' => 'confirmed'])->assertSessionHas('success');
        $this->assertSame('confirmed', $interview->fresh()->candidate_response);

        $other = Application::where('user_id', '!=', $this->candidate->id)->firstOrFail();
        $this->post(route('candidate.applications.interview.respond', $other->id), ['response' => 'confirmed'])->assertNotFound();
    }

    public function test_candidate_declining_interview_cancels_schedule_and_withdraws_application(): void
    {
        $job = $this->createApprovedJob('Tin từ chối phỏng vấn');
        $application = $this->applyTo($job);
        $this->actingAs($this->employer)->post(route('employer.applications.invite', $application->id), [
            'interview_date' => now()->addDays(3)->format('Y-m-d H:i'),
            'interview_type' => 'online',
            'location_or_link' => 'https://meet.example/phong-tu-choi',
        ])->assertSessionHas('success');

        $respond = route('candidate.applications.interview.respond', $application->id);
        $this->actingAs($this->candidate)->post($respond, ['response' => 'declined', 'candidate_note' => 'Em đã nhận việc nơi khác'])
            ->assertSessionHas('success');

        $interview = Interview::where('application_id', $application->id)->firstOrFail();
        $this->assertSame('declined', $interview->candidate_response);
        $this->assertSame('cancelled', $interview->status);
        $this->assertSame('withdrawn', $application->fresh()->status);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->employer->id,
            'type' => 'interview_response',
            'title' => 'Ứng viên từ chối phỏng vấn',
        ]);

        $this->get(route('candidate.applications'))->assertSee('Bạn đã từ chối lịch phỏng vấn')->assertSee('Em đã nhận việc nơi khác');
        $this->post($respond, ['response' => 'confirmed'])->assertSessionHas('error');
        $this->assertSame('withdrawn', $application->fresh()->status);

        $this->actingAs($this->employer)->get(route('employer.applications', ['job_id' => $job->id]))
            ->assertSee('Ứng viên từ chối phỏng vấn')
            ->assertSee('Em đã nhận việc nơi khác');
        $this->post(route('employer.applications.invite', $application->id), [
            'interview_date' => now()->addDays(4)->format('Y-m-d H:i'),
            'interview_type' => 'online',
            'location_or_link' => 'https://meet.example/phong-khac',
        ])->assertSessionHas('error');
        $this->assertSame('cancelled', $interview->fresh()->status);
    }

    public function test_job_views_are_counted_once_per_session(): void
    {
        $job = JobPost::active()->firstOrFail();
        $before = $job->views_count;

        $this->get(route('jobs.show', $job->id))->assertOk();
        $this->get(route('jobs.show', $job->id))->assertOk();
        $this->get(route('jobs.show', $job->id))->assertOk();

        $this->assertSame($before + 1, $job->fresh()->views_count);
    }

    public function test_salary_sort_uses_minimum_when_maximum_is_missing(): void
    {
        $job = $this->createApprovedJob('Tin chỉ có lương tối thiểu', ['salary_min' => 900, 'salary_max' => null]);

        $this->get(route('jobs.index', ['sort' => 'salary_high']))
            ->assertOk()
            ->assertViewHas('jobs', fn ($jobs): bool => $jobs->first()->id === $job->id);
    }

    public function test_work_mode_is_separate_from_employment_type_and_old_links_still_filter(): void
    {
        $remote = $this->createApprovedJob('Tin part-time từ xa', ['type' => 'part-time', 'work_mode' => 'remote']);

        $this->actingAs($this->employer)->post(route('employer.jobs.store'), $this->jobData(['type' => 'remote']))->assertSessionHasErrors('type');

        foreach ([['work_mode' => 'remote'], ['type' => 'remote'], ['type' => 'part-time', 'work_mode' => 'remote']] as $filters) {
            $this->get(route('jobs.index', $filters))->assertOk()->assertViewHas('jobs', function ($jobs) use ($remote): bool {
                return $jobs->getCollection()->contains('id', $remote->id)
                    && $jobs->getCollection()->every(fn (JobPost $job): bool => $job->work_mode === 'remote');
            });
        }
        $this->get(route('jobs.show', $remote->id))->assertSee('Bán thời gian · Từ xa');
    }

    public function test_job_without_required_skills_has_no_match_percentage(): void
    {
        $this->candidate->skills()->sync(Skill::take(2)->pluck('id'));
        $job = $this->createApprovedJob('Tin không nêu kỹ năng');

        $this->actingAs($this->candidate)->get(route('jobs.show', $job->id))
            ->assertOk()
            ->assertSee('Nhà tuyển dụng chưa nêu kỹ năng bắt buộc')
            ->assertDontSee('Độ phù hợp kỹ năng: <strong>100%</strong>', false);
    }

    public function test_deadline_is_capped_on_create_and_renew(): void
    {
        $this->actingAs($this->employer)->post(route('employer.jobs.store'), $this->jobData([
            'deadline' => now()->addDays(JobPost::MAX_OPEN_DAYS + 1)->toDateString(),
        ]))->assertSessionHasErrors('deadline');

        $job = $this->createApprovedJob('Tin gia hạn', ['deadline' => now()->addDays(50)->toDateString()]);
        $this->actingAs($this->employer)->post(route('employer.jobs.renew', $job->id), ['extend_days' => 30])->assertSessionHas('success');
        $this->assertSame(JobPost::maxDeadline()->toDateString(), $job->fresh()->deadline->toDateString());

        $this->post(route('employer.jobs.renew', $job->id), ['extend_days' => 30])->assertSessionHas('error');
    }

    public function test_admin_can_feature_only_approved_jobs_and_featured_jobs_come_first(): void
    {
        $this->actingAs($this->employer)->post(route('employer.jobs.store'), $this->jobData(['title' => 'Tin chờ duyệt nổi bật']))->assertSessionHas('success');
        $pending = JobPost::where('title', 'Tin chờ duyệt nổi bật')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.jobs.feature', $pending->id))->assertSessionHas('error');
        $this->assertFalse($pending->fresh()->is_featured);

        JobPost::query()->update(['is_featured' => false]);
        $job = JobPost::active()->oldest('id')->firstOrFail();
        $this->post(route('admin.jobs.feature', $job->id))->assertSessionHas('success');
        $this->assertTrue($job->fresh()->is_featured);

        $this->get(route('jobs.index'))->assertViewHas('jobs', fn ($jobs): bool => $jobs->first()->id === $job->id);
    }

    public function test_refresh_demo_command_extends_expired_jobs_and_past_interviews(): void
    {
        $job = JobPost::active()->firstOrFail();
        $job->update(['deadline' => now()->subDays(10)->toDateString()]);
        $closed = JobPost::where('id', '!=', $job->id)->firstOrFail();
        $closed->update(['status' => 'closed', 'deadline' => now()->subDays(10)->toDateString()]);

        $application = Application::where('status', 'interview')->whereHas('interview')->firstOrFail();
        $application->interview->update(['status' => 'scheduled', 'interview_date' => now()->subDays(2)->setTime(9, 30)]);

        $this->artisan('jobconnect:refresh-demo --dry-run')->assertSuccessful();
        $this->assertTrue($job->fresh()->is_expired);

        $this->artisan('jobconnect:refresh-demo')->assertSuccessful();
        $deadline = $job->fresh()->deadline;
        $this->assertTrue($deadline->gte(now()->addDays(14)->startOfDay()) && $deadline->lte(JobPost::maxDeadline()));
        $this->assertTrue($closed->fresh()->is_expired);
        $interviewDate = $application->interview->fresh()->interview_date;
        $this->assertTrue($interviewDate->isFuture());
        $this->assertSame('09:30', $interviewDate->format('H:i'));
    }

    public function test_core_job_fields_are_locked_once_candidates_have_applied(): void
    {
        $job = $this->createApprovedJob('Tin đã có ứng viên');
        $this->applyTo($job);

        $this->actingAs($this->employer)->get(route('employer.jobs.edit', $job->id))->assertSee('Tin đã có ứng viên nộp hồ sơ');
        $this->put(route('employer.jobs.update', $job->id), $this->jobData([
            'title' => 'Đổi sang vị trí khác',
            'type' => 'internship',
            'description' => 'Mô tả mới chi tiết hơn để ứng viên hiểu rõ công việc cần làm hằng ngày.',
        ]))->assertSessionHas('success');

        $job->refresh();
        $this->assertSame('Tin đã có ứng viên', $job->title);
        $this->assertSame('full-time', $job->type);
        $this->assertStringStartsWith('Mô tả mới', $job->description);
        $this->assertSame('pending', $job->status);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->candidate->id, 'type' => 'job_updated']);
    }
}

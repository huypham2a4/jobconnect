<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kiểm thử các bản vá bảo mật: email đặt lại mật khẩu, độ mạnh mật khẩu,
 * đăng xuất phiên cũ khi đổi mật khẩu, giới hạn tần suất và route chỉ nhận id dạng số.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->candidate = User::where('email', 'ungvien@jobconnect.vn')->firstOrFail();
    }

    public function test_forgot_password_sends_reset_email_with_working_link(): void
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => $this->candidate->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail): bool {
            return $mail->hasTo($this->candidate->email)
                && str_contains($mail->resetUrl, '/reset-password/')
                && $mail->user->is($this->candidate);
        });
    }

    public function test_forgot_password_does_not_send_email_for_unknown_or_locked_accounts(): void
    {
        Mail::fake();
        $this->candidate->update(['is_active' => false]);

        $this->post(route('password.email'), ['email' => 'khong-ton-tai@example.test'])->assertSessionHas('success');
        $this->post(route('password.email'), ['email' => $this->candidate->email])->assertSessionHas('success');

        Mail::assertNothingSent();
    }

    public function test_reset_email_renders_link_and_expiry(): void
    {
        $html = (new ResetPasswordMail($this->candidate, 'https://jobconnect.test/reset-password/abc'))->render();

        $this->assertStringContainsString('https://jobconnect.test/reset-password/abc', $html);
        $this->assertStringContainsString('60 phút', $html);
        $this->assertStringContainsString(e($this->candidate->name), $html);
    }

    public function test_weak_passwords_are_rejected_on_register(): void
    {
        foreach (['abc123', 'chuachuso', '12345678'] as $weak) {
            $this->post(route('register.post'), [
                'name' => 'Mật khẩu yếu', 'email' => 'weak-'.$weak.'@example.test', 'role' => 'candidate',
                'password' => $weak, 'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');
        }

        $this->assertDatabaseMissing('users', ['name' => 'Mật khẩu yếu']);
    }

    public function test_changing_password_keeps_current_session_and_logs_out_other_devices(): void
    {
        $this->actingAs($this->candidate)->get(route('candidate.dashboard'))->assertOk();

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'MatKhauMoi123',
            'password_confirmation' => 'MatKhauMoi123',
        ])->assertSessionHas('success');

        // Thiết bị đang đổi mật khẩu vẫn dùng tiếp được.
        $this->get(route('candidate.dashboard'))->assertOk();

        // Mật khẩu bị đổi từ nơi khác: phiên này phải đăng nhập lại.
        $this->candidate->forceFill(['password' => Hash::make('DoiTuNoiKhac456')])->save();
        $this->get(route('candidate.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_register_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('register.post'), ['name' => '', 'email' => 'x', 'role' => 'candidate']);
        }

        $this->post(route('register.post'), ['name' => '', 'email' => 'x', 'role' => 'candidate'])->assertStatus(429);
    }

    public function test_non_numeric_ids_return_not_found_instead_of_errors(): void
    {
        $this->get('/jobs/abc')->assertNotFound();
        $this->actingAs($this->candidate)->post('/candidate/applications/abc/withdraw')->assertNotFound();
    }

    public function test_employer_without_company_is_sent_to_company_form_and_can_create_it(): void
    {
        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $this->actingAs($employer)->get(route('employer.dashboard'))->assertRedirect(route('employer.company'));
        $this->assertSame(0, Company::where('user_id', $employer->id)->count());

        $this->get(route('employer.company'))->assertOk();
        $this->put(route('employer.company.update'), ['name' => 'Công ty Mới Tạo', 'city' => config('provinces')[0]])
            ->assertRedirect(route('employer.dashboard'));

        $company = Company::where('user_id', $employer->id)->firstOrFail();
        $this->assertSame('Công ty Mới Tạo', $company->name);
        $this->assertFalse((bool) $company->is_verified);
        $this->get(route('employer.dashboard'))->assertOk();
    }
}

<?php

namespace App\Http\Requests\Employer;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\RolePermission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

/**
 * Kiểm tra lời mời / đổi lịch phỏng vấn.
 */
class InviteInterviewRequest extends FormRequest
{
    protected ?Application $application = null;

    public function application(): Application
    {
        return $this->application ??= Application::with('jobPost.company')->findOrFail($this->route('id'));
    }

    /**
     * Hồ sơ phải thuộc công ty mình (không thì 404) và vai trò phải được cấp quyền tạo/sửa lịch (không thì 403).
     */
    public function authorize(): bool
    {
        $application = $this->application();
        Gate::authorize('manage', $application);

        $permission = $application->interview()->exists() ? 'interviews.update' : 'interviews.create';
        abort_unless(RolePermission::allows($this->user()->role, $permission), 403, 'Bạn chưa được cấp quyền thực hiện thao tác này với lịch phỏng vấn.');

        $this->ensureApplicationCanBeScheduled($application);

        return true;
    }

    /**
     * Hồ sơ đã rút hoặc đã có kết quả thì báo ngay, trước cả lỗi nhập liệu của form.
     */
    protected function ensureApplicationCanBeScheduled(Application $application): void
    {
        $error = match ($application->statusEnum()) {
            ApplicationStatus::Withdrawn => 'Ứng viên đã rút hồ sơ này.',
            ApplicationStatus::Accepted, ApplicationStatus::Rejected => 'Hồ sơ đã có kết quả ('.$application->status_label.'), không thể xếp lịch phỏng vấn.',
            default => null,
        };

        if ($error) {
            throw new HttpResponseException(back()->with('error', $error));
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'interview_date' => ['required', 'date', 'after:now'],
            'interview_type' => ['required', 'in:online,offline'],
            'location_or_link' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'interview_date.required' => 'Vui lòng chọn thời gian phỏng vấn.',
            'interview_date.after' => 'Thời gian phỏng vấn phải ở tương lai.',
            'location_or_link.required' => 'Vui lòng cung cấp link họp trực tuyến hoặc địa chỉ phỏng vấn.',
        ];
    }
}

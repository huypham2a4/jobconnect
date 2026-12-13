<?php

namespace App\Http\Requests\Employer;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra yêu cầu đổi trạng thái hồ sơ của nhà tuyển dụng.
 */
class UpdateApplicationStatusRequest extends FormRequest
{
    protected ?Application $application = null;

    public function application(): Application
    {
        return $this->application ??= Application::with('jobPost.company')->findOrFail($this->route('id'));
    }

    public function authorize(): bool
    {
        Gate::authorize('manage', $this->application());

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nhà tuyển dụng không được tự đặt "Đã rút hồ sơ", đó là thao tác của ứng viên.
            'status' => ['required', Rule::enum(ApplicationStatus::class)->except([ApplicationStatus::Withdrawn])],
        ];
    }

    public function newStatus(): ApplicationStatus
    {
        return ApplicationStatus::from($this->validated('status'));
    }
}

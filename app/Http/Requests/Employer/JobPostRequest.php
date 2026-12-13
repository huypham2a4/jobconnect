<?php

namespace App\Http\Requests\Employer;

use App\Models\JobPost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra dữ liệu tin tuyển dụng, dùng chung cho tạo mới và cập nhật.
 */
class JobPostRequest extends FormRequest
{
    protected ?JobPost $jobPost = null;

    /**
     * Tin đang được sửa (null khi tạo tin mới).
     */
    public function jobPost(): ?JobPost
    {
        if ($this->route('id') === null) {
            return null;
        }

        return $this->jobPost ??= JobPost::with('company')->findOrFail($this->route('id'));
    }

    public function isNew(): bool
    {
        return $this->jobPost() === null;
    }

    /**
     * Tạo tin: middleware vai trò đã kiểm tra. Sửa tin: chỉ chủ tin (tin công ty khác trả về 404).
     */
    public function authorize(): bool
    {
        if ($job = $this->jobPost()) {
            Gate::authorize('manage', $job);
        }

        return true;
    }

    /**
     * Tin đã có người nộp hồ sơ: giữ nguyên các thông tin cốt lõi ứng viên đã dựa vào để nộp.
     */
    protected function prepareForValidation(): void
    {
        $job = $this->jobPost();

        if ($job && $job->hasActiveApplicants()) {
            $this->merge($job->only(JobPost::LOCKED_FIELDS_WHEN_HAS_APPLICANTS));
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'type' => ['required', Rule::in(array_keys(JobPost::TYPES))],
            'work_mode' => ['required', Rule::in(array_keys(JobPost::WORK_MODES))],
            'experience_level' => ['required', 'in:all,intern,fresher,junior,middle,senior,lead'],
            'salary_min' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'salary_max' => array_merge(
                ['nullable', 'numeric', 'min:0', 'max:1000'],
                $this->filled('salary_min') ? ['gte:salary_min'] : []
            ),
            'salary_negotiable' => ['nullable', 'boolean'],
            'deadline' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.JobPost::maxDeadline()->toDateString()],
            'description' => ['required', 'string', 'min:30'],
            'requirements' => ['nullable', 'string'],
            'benefits' => ['nullable', 'string'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề vị trí tuyển dụng.',
            'category_id.required' => 'Vui lòng chọn ngành nghề.',
            'location_id.required' => 'Vui lòng chọn địa điểm làm việc.',
            'salary_min.max' => 'Lương tối thiểu nhập theo đơn vị triệu đồng và không quá 1000.',
            'salary_max.max' => 'Lương tối đa nhập theo đơn vị triệu đồng và không quá 1000.',
            'salary_max.gte' => 'Lương tối đa phải lớn hơn hoặc bằng lương tối thiểu.',
            'deadline.required' => 'Vui lòng chọn hạn nộp hồ sơ.',
            'deadline.before_or_equal' => 'Hạn nộp hồ sơ tối đa '.JobPost::MAX_OPEN_DAYS.' ngày kể từ hôm nay (đến '.JobPost::maxDeadline()->format('d/m/Y').'). Khi gần hết hạn bạn có thể gia hạn thêm.',
            'deadline.after_or_equal' => $this->isNew()
                ? 'Hạn nộp hồ sơ phải từ hôm nay trở đi.'
                : 'Hạn nộp hồ sơ phải từ hôm nay trở đi. Tin đã hết hạn cần chọn hạn mới trước khi gửi duyệt lại.',
            'description.required' => 'Vui lòng nhập mô tả chi tiết công việc.',
            'description.min' => 'Mô tả công việc tối thiểu 30 ký tự.',
        ];
    }

    /**
     * Dữ liệu đã kiểm tra, đổi lương từ triệu đồng sang đồng để lưu database.
     *
     * @return array<string, mixed>
     */
    public function jobAttributes(): array
    {
        $validated = $this->validated();

        return [
            'category_id' => $validated['category_id'],
            'location_id' => $validated['location_id'],
            'title' => $validated['title'],
            'type' => $validated['type'],
            'work_mode' => $validated['work_mode'],
            'experience_level' => $validated['experience_level'],
            'salary_min' => isset($validated['salary_min']) ? $validated['salary_min'] * 1000000 : null,
            'salary_max' => isset($validated['salary_max']) ? $validated['salary_max'] * 1000000 : null,
            'salary_negotiable' => $this->boolean('salary_negotiable'),
            'deadline' => $validated['deadline'],
            'description' => $validated['description'],
            'requirements' => $validated['requirements'] ?? null,
            'benefits' => $validated['benefits'] ?? null,
        ];
    }
}

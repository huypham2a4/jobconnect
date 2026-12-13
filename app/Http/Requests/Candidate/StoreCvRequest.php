<?php

namespace App\Http\Requests\Candidate;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm tra tệp CV ứng viên tải lên (PDF/Word, tối đa 5MB).
 */
class StoreCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCandidate() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'cv_file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng đặt tên cho hồ sơ CV.',
            'cv_file.required' => 'Vui lòng chọn tệp tin CV từ máy tính.',
            'cv_file.mimes' => 'Hồ sơ phải có định dạng .pdf, .doc hoặc .docx.',
            'cv_file.max' => 'Dung lượng tệp không được vượt quá 5MB.',
        ];
    }
}

<?php

namespace App\Http\Requests\Candidate;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra nội dung CV ứng viên tự tạo trên JobConnect (CV online).
 */
class SaveOnlineCvRequest extends FormRequest
{
    /**
     * Màu chủ đạo cho mẫu CV: khóa => [tên hiển thị, mã màu].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const THEMES = [
        'blue' => ['Xanh dương', '#2563eb'],
        'green' => ['Xanh lá', '#059669'],
        'red' => ['Đỏ đô', '#b91c1c'],
        'slate' => ['Xám than', '#334155'],
    ];

    /**
     * Các mục có nhiều dòng (kinh nghiệm, học vấn, dự án) và tên cột chính bắt buộc của mỗi dòng.
     *
     * @var array<string, string>
     */
    public const LIST_SECTIONS = [
        'experiences' => 'organization',
        'educations' => 'organization',
        'projects' => 'name',
    ];

    public const MAX_LIST_ITEMS = 10;

    public const MAX_PHOTO_KB = 3072;

    public function authorize(): bool
    {
        return $this->user()?->isCandidate() ?? false;
    }

    /**
     * Bỏ các dòng để trống hoàn toàn trong mục kinh nghiệm/học vấn/dự án trước khi kiểm tra.
     */
    protected function prepareForValidation(): void
    {
        $lists = [];

        foreach (array_keys(self::LIST_SECTIONS) as $section) {
            $lists[$section] = collect($this->input($section, []))
                ->filter(fn ($item): bool => is_array($item) && collect($item)->contains(fn ($value): bool => filled($value)))
                ->values()
                ->all();
        }

        $this->merge($lists);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'theme' => ['required', Rule::in(array_keys(self::THEMES))],
            'full_name' => ['required', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'website' => ['nullable', 'url', 'max:255'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'skills' => ['nullable', 'string', 'max:2000'],
            'certificates' => ['nullable', 'string', 'max:2000'],
            'activities' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB, 'dimensions:min_width=100,min_height=100,max_width=6000,max_height=6000'],
            'remove_photo' => ['nullable', 'boolean'],
            'source_cv_id' => ['nullable', 'integer'],
        ];

        foreach (self::LIST_SECTIONS as $section => $mainField) {
            $rules[$section] = ['array', 'max:'.self::MAX_LIST_ITEMS];
            $rules["{$section}.*.{$mainField}"] = ['required', 'string', 'max:150'];
            $rules["{$section}.*.role"] = ['nullable', 'string', 'max:150'];
            $rules["{$section}.*.period"] = ['nullable', 'string', 'max:60'];
            $rules["{$section}.*.description"] = ['nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng đặt tên cho hồ sơ CV.',
            'full_name.required' => 'Vui lòng nhập họ và tên trên CV.',
            'email.email' => 'Email trên CV không đúng định dạng.',
            'website.url' => 'Liên kết cá nhân phải là địa chỉ web đầy đủ (bắt đầu bằng http:// hoặc https://).',
            'birthday.before' => 'Ngày sinh phải trước ngày hôm nay.',
            'photo.image' => 'Ảnh đại diện phải là tệp hình ảnh.',
            'photo.mimes' => 'Ảnh đại diện chỉ nhận định dạng JPG, PNG hoặc WEBP.',
            'photo.max' => 'Ảnh đại diện không được vượt quá 3MB.',
            'photo.dimensions' => 'Ảnh đại diện cần tối thiểu 100x100 px.',
            'experiences.*.organization.required' => 'Mỗi dòng kinh nghiệm cần có tên công ty.',
            'educations.*.organization.required' => 'Mỗi dòng học vấn cần có tên trường.',
            'projects.*.name.required' => 'Mỗi dòng dự án cần có tên dự án.',
            'experiences.max' => 'Mục kinh nghiệm chỉ được tối đa '.self::MAX_LIST_ITEMS.' dòng.',
            'educations.max' => 'Mục học vấn chỉ được tối đa '.self::MAX_LIST_ITEMS.' dòng.',
            'projects.max' => 'Mục dự án chỉ được tối đa '.self::MAX_LIST_ITEMS.' dòng.',
        ];
    }

    /**
     * Nội dung CV đã chuẩn hóa để lưu vào cột content (chưa gồm ảnh, controller tự gắn đường dẫn ảnh).
     *
     * @return array<string, mixed>
     */
    public function cvContent(): array
    {
        $validated = $this->validated();
        $content = collect($validated)->except(['title', 'photo', 'remove_photo', 'source_cv_id'])->all();

        foreach (array_keys(self::LIST_SECTIONS) as $section) {
            $content[$section] = collect($validated[$section] ?? [])
                ->map(fn (array $item): array => array_map(fn ($value) => is_string($value) ? trim($value) : $value, $item))
                ->values()
                ->all();
        }

        return $content;
    }
}

<?php

namespace App\Http\Requests\Employer;

use App\Models\Company;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm tra thông tin doanh nghiệp của nhà tuyển dụng.
 */
class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEmployer() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $company = $this->user()->company;

        return [
            'name' => ['required', 'string', 'max:255'],
            'tax_code' => ['nullable', 'string', 'regex:'.Company::TAX_CODE_PATTERN, Rule::unique('companies', 'tax_code')->ignore($company?->id)],
            // Cho phép giữ tỉnh cũ (dữ liệu trước khi có danh sách 34 tỉnh) để không bắt NTD sửa lại.
            'city' => ['required', 'string', 'max:100', Rule::in(array_filter([...config('provinces'), $company?->city]))],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'size' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Tên công ty không được để trống.',
            'tax_code.regex' => 'Mã số thuế gồm 10 chữ số (chi nhánh thêm -001, -002...).',
            'tax_code.unique' => 'Mã số thuế này đã được một doanh nghiệp khác đăng ký.',
            'city.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'city.in' => 'Tỉnh/thành phố không có trong danh sách.',
            'website.url' => 'Địa chỉ website không hợp lệ.',
        ];
    }
}

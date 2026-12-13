<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'tax_code',
        'slug',
        'logo',
        'website',
        'address',
        'city',
        'size',
        'description',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Mã số thuế doanh nghiệp: 10 số, chi nhánh thêm hậu tố -001.
     */
    public const TAX_CODE_PATTERN = '/^\d{10}(-\d{3})?$/';

    /**
     * Doanh nghiệp được hiển thị công khai: tài khoản nhà tuyển dụng không bị khóa.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $user) => $user->where('is_active', true));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobPosts(): HasMany
    {
        return $this->hasMany(JobPost::class);
    }
}

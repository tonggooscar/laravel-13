<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'sort_order', 'is_active'])]
class VoucherCategory extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get all vouchers in this category.
     *
     * @return HasMany<Voucher, $this>
     */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get only active vouchers in this category.
     *
     * @return HasMany<Voucher, $this>
     */
    public function activeVouchers(): HasMany
    {
        return $this->vouchers()->where('status', 'Active');
    }

    /**
     * Scope query to active categories.
     *
     * @param  Builder<VoucherCategory>  $query
     * @return Builder<VoucherCategory>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}

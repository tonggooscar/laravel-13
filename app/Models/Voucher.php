<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['voucher_category_id', 'product_code', 'name', 'description', 'price', 'status', 'sort_order'])]
class Voucher extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'voucher_category_id' => 'integer',
            'price' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the category this voucher belongs to.
     *
     * @return BelongsTo<VoucherCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(VoucherCategory::class, 'voucher_category_id');
    }

    /**
     * Get orders placed for this voucher.
     *
     * @return HasMany<VoucherOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(VoucherOrder::class);
    }

    /**
     * Scope query to active vouchers.
     *
     * @param  Builder<Voucher>  $query
     * @return Builder<Voucher>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'Active');
    }

    /**
     * Format the voucher price in Indonesian Rupiah.
     */
    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }

    /**
     * Return a human-readable description fallback when none is set.
     */
    public function resolvedDescription(): string
    {
        if (is_string($this->description) && trim($this->description) !== '' && trim($this->description) !== '-') {
            return trim($this->description);
        }

        return 'Voucher digital resmi '.$this->name.' siap digunakan setelah pembayaran terverifikasi.';
    }
}

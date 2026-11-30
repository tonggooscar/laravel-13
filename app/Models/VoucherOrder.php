<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'voucher_id',
    'order_code',
    'email',
    'voucher_name',
    'voucher_description',
    'price',
    'voucher_code',
    'qris_payload',
    'status',
    'email_sent_at',
])]
class VoucherOrder extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'voucher_id' => 'integer',
            'price' => 'integer',
            'email_sent_at' => 'datetime',
        ];
    }

    /**
     * Get the purchased voucher.
     *
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * Format the order price in Indonesian Rupiah.
     */
    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}

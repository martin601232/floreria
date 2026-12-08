<?php

namespace App\Models;

use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'voucher_campaign_id',
    'customer_id',
    'public_id',
    'token',
    'token_hash',
    'redeemed_at',
    'redeemed_by_user_id',
    'email_sent_at',
    'whatsapp_sent_at',
])]
#[Hidden(['public_id', 'token', 'token_hash'])]
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Voucher $voucher): void {
            $voucher->public_id ??= (string) Str::uuid();
        });
    }

    /** @return BelongsTo<VoucherCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VoucherCampaign::class, 'voucher_campaign_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'redeemed_at' => 'datetime',
            'email_sent_at' => 'datetime',
            'whatsapp_sent_at' => 'datetime',
        ];
    }
}

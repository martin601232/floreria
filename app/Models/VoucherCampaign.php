<?php

namespace App\Models;

use Database\Factories\VoucherCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'discount_percentage'])]
class VoucherCampaign extends Model
{
    /** @use HasFactory<VoucherCampaignFactory> */
    use HasFactory;

    /** @return HasMany<Voucher, $this> */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    protected function casts(): array
    {
        return [
            'discount_percentage' => 'decimal:2',
        ];
    }
}

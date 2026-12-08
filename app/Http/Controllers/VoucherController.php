<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function show(Request $request, string $code): View
    {
        $voucher = $this->findVoucher($code)->load(['campaign', 'customer', 'redeemedBy']);

        if (! Auth::check() && ! app()->isLocal()) {
            $request->session()->put('url.intended', route('vouchers.scan', ['code' => $code]));
        }

        return view('vouchers.scan', [
            'voucher' => $voucher,
            'canRedeem' => Auth::check() || app()->isLocal(),
        ]);
    }

    public function redeem(Request $request, string $code): RedirectResponse
    {
        $voucher = $this->findVoucher($code);

        $redeemed = Voucher::query()
            ->whereKey($voucher->id)
            ->whereNull('redeemed_at')
            ->update([
                'redeemed_at' => now(),
                'redeemed_by_user_id' => $request->user()?->id,
                'updated_at' => now(),
            ]);

        if ($redeemed === 0) {
            return to_route('vouchers.scan', ['code' => $voucher->public_id])
                ->withErrors(['voucher' => 'Este voucher ya fue utilizado.']);
        }

        return to_route('vouchers.scan', ['code' => $voucher->public_id])
            ->with('status', 'Voucher canjeado correctamente.');
    }

    private function findVoucher(string $code): Voucher
    {
        return Voucher::query()
            ->where(function (Builder $query) use ($code): void {
                $query->where('public_id', $code)
                    ->orWhere('token_hash', hash('sha256', $code));
            })
            ->firstOrFail();
    }
}

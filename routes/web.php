<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\VoucherCampaignController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [SessionController::class, 'create'])->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/v/{code}', [VoucherController::class, 'show'])->name('vouchers.scan');

$registerStaffRoutes = function (): void {
    Route::get('/', fn () => to_route('campaigns.index'));
    Route::get('/campaigns', [VoucherCampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/create', [VoucherCampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/campaigns', [VoucherCampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [VoucherCampaignController::class, 'show'])->name('campaigns.show');
    Route::post('/campaigns/{campaign}/emails/send', [VoucherCampaignController::class, 'sendEmails'])->name('campaigns.emails.send');
    Route::post('/campaigns/{campaign}/whatsapp/send', [VoucherCampaignController::class, 'sendWhatsApp'])->name('campaigns.whatsapp.send');
    Route::post('/vouchers/{voucher}/email/send', [VoucherCampaignController::class, 'sendVoucherEmail'])->name('vouchers.email.send');
    Route::post('/vouchers/{voucher}/whatsapp/send', [VoucherCampaignController::class, 'sendVoucherWhatsApp'])->name('vouchers.whatsapp.send');
    Route::get('/scanner', fn () => view('vouchers.reader'))->name('vouchers.reader');
    Route::post('/v/{code}/redeem', [VoucherController::class, 'redeem'])->name('vouchers.redeem');
};

if (app()->isLocal()) {
    $registerStaffRoutes();
} else {
    Route::middleware('auth')->group($registerStaffRoutes);
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->uuid('public_id')->nullable()->unique();
        });

        DB::table('vouchers')
            ->whereNull('public_id')
            ->orderBy('id')
            ->chunkById(500, function (Collection $vouchers): void {
                foreach ($vouchers as $voucher) {
                    DB::table('vouchers')
                        ->where('id', $voucher->id)
                        ->update(['public_id' => (string) Str::uuid()]);
                }
            });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->uuid('public_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropUnique('vouchers_public_id_unique');
            $table->dropColumn('public_id');
        });
    }
};

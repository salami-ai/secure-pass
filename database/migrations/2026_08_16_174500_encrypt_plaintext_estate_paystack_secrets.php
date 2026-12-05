<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $estates = DB::table('estates')
            ->whereNotNull('paystack_secret_key')
            ->get();

        foreach ($estates as $estate) {
            $value = (string) $estate->paystack_secret_key;

            if ($value === '') {
                DB::table('estates')->where('id', $estate->id)->update([
                    'paystack_secret_key' => null,
                ]);

                continue;
            }

            if (! str_starts_with($value, 'sk_test_') && ! str_starts_with($value, 'sk_live_')) {
                continue;
            }

            DB::table('estates')->where('id', $estate->id)->update([
                'paystack_secret_key' => Crypt::encryptString($value),
            ]);
        }
    }

    public function down(): void
    {
        // Irreversible: existing secrets stay encrypted.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->string('paystack_public_key')->nullable()->after('paystack_customer_code');
            $table->text('paystack_secret_key')->nullable()->after('paystack_public_key');
        });
    }

    public function down(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->dropColumn(['paystack_public_key', 'paystack_secret_key']);
        });
    }
};

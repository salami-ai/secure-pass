<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable()->after('subscription_status');
            $table->timestamp('subscription_renews_at')->nullable()->after('trial_ends_at');
            $table->string('paystack_customer_code')->nullable()->after('subscription_renews_at');
        });
    }

    public function down(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'subscription_renews_at', 'paystack_customer_code']);
        });
    }
};

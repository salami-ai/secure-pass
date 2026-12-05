<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->string('billing_interval')->default('month')->after('subscription_plan');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('interval')->default('month')->after('plan');
        });

        Schema::table('estate_access_requests', function (Blueprint $table) {
            $table->string('requested_billing_interval')->default('month')->after('requested_plan');
        });
    }

    public function down(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->dropColumn('billing_interval');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn('interval');
        });

        Schema::table('estate_access_requests', function (Blueprint $table) {
            $table->dropColumn('requested_billing_interval');
        });
    }
};

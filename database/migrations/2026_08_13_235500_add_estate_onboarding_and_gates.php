<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->string('onboarding_step')->default('estate')->after('sms_billing_status');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_step');
        });

        Schema::create('gates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['estate_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gates');

        Schema::table('estates', function (Blueprint $table) {
            $table->dropColumn(['onboarding_step', 'onboarding_completed_at']);
        });
    }
};

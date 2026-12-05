<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->string('default_otp_channel')->default('whatsapp')->after('branding_color');
            $table->boolean('whatsapp_enabled')->default(true)->after('default_otp_channel');
            $table->boolean('allow_resident_whatsapp_share')->default(true)->after('whatsapp_enabled');
            $table->boolean('sms_enabled')->default(false)->after('allow_resident_whatsapp_share');
            $table->string('sms_billing_status')->default('disabled')->after('sms_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('estates', function (Blueprint $table) {
            $table->dropColumn([
                'default_otp_channel',
                'whatsapp_enabled',
                'allow_resident_whatsapp_share',
                'sms_enabled',
                'sms_billing_status',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->string('provider')->nullable()->after('channel');
            $table->string('code_hash')->nullable()->after('code');
            $table->string('provider_message_id')->nullable()->after('status');
            $table->json('provider_meta')->nullable()->after('provider_message_id');
            $table->text('error_message')->nullable()->after('provider_meta');
        });
    }

    public function down(): void
    {
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->dropColumn([
                'provider',
                'code_hash',
                'provider_message_id',
                'provider_meta',
                'error_message',
            ]);
        });
    }
};

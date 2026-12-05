<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('visitor_name');
            $table->string('visitor_phone');
            $table->string('visit_purpose');
            $table->string('entry_method');
            $table->string('vehicle_make')->nullable();
            $table->string('vehicle_color')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('status')->default('pending');
            $table->string('otp_code', 10)->nullable();
            $table->timestamp('scheduled_for');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_passes');
    }
};

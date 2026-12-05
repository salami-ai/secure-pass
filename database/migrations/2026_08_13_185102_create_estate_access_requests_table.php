<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estate_access_requests', function (Blueprint $table) {
            $table->id();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone')->nullable();
            $table->string('estate_name');
            $table->string('city');
            $table->string('state');
            $table->unsignedInteger('approximate_units')->nullable();
            $table->string('requested_plan')->default('growth');
            $table->boolean('wants_sms_addon')->default(false);
            $table->text('message')->nullable();
            $table->string('status')->default('pending');
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('estate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('estate_admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('contact_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estate_access_requests');
    }
};

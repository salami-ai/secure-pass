<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('city');
            $table->string('state');
            $table->string('contact_phone');
            $table->string('contact_email');
            $table->string('subscription_plan')->default('growth');
            $table->string('subscription_status')->default('active');
            $table->unsignedInteger('max_units')->default(500);
            $table->string('branding_color')->default('#14b8a6');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estates');
    }
};

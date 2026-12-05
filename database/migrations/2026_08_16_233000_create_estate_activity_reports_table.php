<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estate_activity_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->date('date_from');
            $table->date('date_to');
            $table->boolean('include_visitor_passes')->default(true);
            $table->boolean('include_levy_payments')->default(true);
            $table->json('summary')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('share_token', 64)->nullable()->unique();
            $table->timestamp('shared_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estate_activity_reports');
    }
};

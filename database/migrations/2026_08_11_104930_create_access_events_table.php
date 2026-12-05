<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_pass_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gate_name');
            $table->string('event_type');
            $table->string('entry_method');
            $table->string('verified_by');
            $table->timestamp('event_time');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_events');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_nominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            
            $table->string('nominee_name');
            $table->string('nominee_unit');
            $table->string('nominee_contact');
            $table->string('position');
            
            $table->string('proposer_name');
            $table->string('proposer_unit');
            $table->string('seconder_name');
            $table->string('seconder_unit');
            
            $table->text('manifesto')->nullable();
            
            $table->string('status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            
            $table->timestamps();

            $table->unique(['estate_id', 'nominee_name', 'position'], 'unique_nomination_per_post');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_nominations');
    }
};

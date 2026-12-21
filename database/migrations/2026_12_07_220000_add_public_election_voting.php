<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->string('public_vote_token', 80)->nullable()->unique();
            $table->boolean('public_vote_enabled')->default(false);
        });

        Schema::create('election_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->timestamp('voted_at')->nullable();
            $table->timestamps();

            $table->unique(['election_id', 'email']);
        });

        Schema::create('election_voter_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('voter_key', 64);
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['election_id', 'voter_key']);
        });

        Schema::create('election_ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('election_position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('election_candidate_id')->constrained()->cascadeOnDelete();
            $table->string('voter_key', 64);
            $table->timestamp('cast_at');
            $table->timestamps();

            $table->unique(['election_position_id', 'voter_key']);
            $table->index(['election_id', 'voter_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_ballots');
        Schema::dropIfExists('election_voter_otps');
        Schema::dropIfExists('election_voters');

        Schema::table('elections', function (Blueprint $table) {
            $table->dropUnique(['public_vote_token']);
            $table->dropColumn(['public_vote_token', 'public_vote_enabled']);
        });
    }
};

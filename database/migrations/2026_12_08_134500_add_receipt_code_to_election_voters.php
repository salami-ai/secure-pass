<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_voters', function (Blueprint $table) {
            $table->string('receipt_code', 12)->nullable()->after('voted_at');
            $table->unique(['election_id', 'receipt_code']);
        });
    }

    public function down(): void
    {
        Schema::table('election_voters', function (Blueprint $table) {
            $table->dropUnique(['election_id', 'receipt_code']);
            $table->dropColumn('receipt_code');
        });
    }
};

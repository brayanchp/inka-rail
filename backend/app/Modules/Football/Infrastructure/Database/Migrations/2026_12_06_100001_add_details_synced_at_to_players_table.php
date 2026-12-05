<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The squad endpoint of the free plan has no shirt number, so each player's details
 * are fetched later in the background. This marks which players are already done.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->timestamp('details_synced_at')->nullable()->after('nationality');
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn('details_synced_at');
        });
    }
};

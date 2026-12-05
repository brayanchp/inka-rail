<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Local copy of football-data.org. Primary keys are the football-data ids, so importing
 * the same competition twice updates rows instead of duplicating them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('code', 10)->nullable()->unique();
            $table->string('name');
            $table->string('type', 30)->nullable();
            $table->string('emblem')->nullable();
            $table->string('plan', 20)->nullable();
            $table->string('area_name')->nullable();
            $table->string('area_code', 10)->nullable();
            $table->string('area_flag')->nullable();
            $table->date('season_start')->nullable();
            $table->date('season_end')->nullable();
            // When it last came in the competitions list from the API.
            $table->timestamp('listed_at')->nullable();
            // When its teams and players were last imported (null = never).
            $table->timestamp('teams_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name');
            $table->string('short_name')->nullable();
            $table->string('tla', 10)->nullable();
            $table->string('crest')->nullable();
            $table->string('address')->nullable();
            $table->string('website')->nullable();
            $table->unsignedSmallInteger('founded')->nullable();
            $table->string('club_colors')->nullable();
            $table->string('venue')->nullable();
            $table->string('area_name')->nullable();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('competition_team', function (Blueprint $table) {
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->primary(['competition_id', 'team_id']);
        });

        Schema::create('players', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            // Current club; null when the player left the squad in a later import.
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('position')->nullable();
            $table->unsignedSmallInteger('shirt_number')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
        Schema::dropIfExists('competition_team');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('competitions');
    }
};

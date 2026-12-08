<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Everyone who won the match. Team games (e.g. all detectives in Hunt for Jack) have several
     * winners; winner_id stays the single winner of one-on-one games (null for a team win).
     */
    public function up(): void
    {
        Schema::table('game_matches', function (Blueprint $table) {
            $table->json('winner_ids')->nullable()->after('winner_id');
        });

        DB::table('game_matches')->whereNotNull('winner_id')->orderBy('id')->each(function ($match) {
            DB::table('game_matches')->where('id', $match->id)->update(['winner_ids' => json_encode([(int) $match->winner_id])]);
        });
    }

    public function down(): void
    {
        Schema::table('game_matches', function (Blueprint $table) {
            $table->dropColumn('winner_ids');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The game Shadow Chase is now called Hunt for Jack. Rename its catalogue row instead of
     * seeding a new one, so its rooms, matches and players' statistics stay with it.
     */
    public function up(): void
    {
        $this->rename('shadow-chase', 'hunt-for-jack', 'Hunt for Jack');
    }

    public function down(): void
    {
        $this->rename('hunt-for-jack', 'shadow-chase', 'Shadow Chase');
    }

    private function rename(string $from, string $to, string $title): void
    {
        if (DB::table('games')->where('slug', $to)->exists()) {
            return;   // already there (e.g. seeded before migrating): leave both rows alone
        }

        DB::table('games')->where('slug', $from)->update([
            'slug' => $to,
            'title' => $title,
            'cover' => "img/games/covers/{$to}.svg",
            'updated_at' => now(),
        ]);
    }
};

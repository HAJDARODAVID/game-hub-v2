<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A browser (usually a TV) that shows a room's game board without anyone logging in.
     * The TV opens /tv, shows a short pairing code, and the room host types that code on their phone.
     */
    public function up(): void
    {
        Schema::create('tv_screens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();          // secret, kept in the TV's cookie
            $table->uuid('channel_key')->unique();           // public real-time channel: tv.{channel_key}
            $table->string('code', 6)->nullable()->unique(); // pairing code shown while not paired
            $table->timestamp('code_expires_at')->nullable();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('paired_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paired_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tv_screens');
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A TV (any browser, no login) that shows a room's game board.
 *
 * Lifecycle: /tv creates a screen and remembers it in a cookie → the screen shows a pairing code →
 * the room host enters the code → the screen shows that room until it is disconnected or the room closes,
 * then it shows a fresh code again.
 */
class TvScreen extends Model
{
    use Prunable;

    public const COOKIE = 'tv_screen';

    /** No 0/O, 1/I/L: easy to read across a living room and to type on a phone. */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const CODE_LENGTH = 6;

    public const CODE_MINUTES = 10;

    protected $fillable = ['room_id', 'paired_by', 'paired_at', 'code', 'code_expires_at', 'last_seen_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TvScreen $screen) {
            $screen->token ??= Str::random(64);
            $screen->channel_key ??= (string) Str::uuid();
            $screen->last_seen_at ??= now();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public static function fromToken(?string $token): ?self
    {
        return is_string($token) && $token !== '' ? static::where('token', $token)->first() : null;
    }

    /** Does this request come from this TV (its cookie holds the token)? */
    public function ownsToken(?string $token): bool
    {
        return is_string($token) && hash_equals($this->token, $token);
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^a-z0-9]/i', '', $code));
    }

    public function hasValidCode(): bool
    {
        return $this->code !== null && $this->code_expires_at?->isFuture();
    }

    /** Show a fresh pairing code (unique among all screens). */
    public function issueCode(): void
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::where('code', $code)->exists());

        $this->update(['code' => $code, 'code_expires_at' => now()->addMinutes(self::CODE_MINUTES)]);
    }

    public function pairWith(Room $room, User $by): void
    {
        $this->update([
            'room_id' => $room->id,
            'paired_by' => $by->id,
            'paired_at' => now(),
            'code' => null,
            'code_expires_at' => null,
        ]);
    }

    public function unpair(): void
    {
        $this->update(['room_id' => null, 'paired_by' => null, 'paired_at' => null]);
    }

    /** At most one write a minute, so a polling TV doesn't hammer the database. */
    public function markSeen(): void
    {
        if (! $this->last_seen_at || $this->last_seen_at->lt(now()->subMinute())) {
            $this->forceFill(['last_seen_at' => now()])->saveQuietly();
        }
    }

    /** `php artisan model:prune` removes TVs nobody has opened for a month. */
    public function prunable(): Builder
    {
        return static::where('last_seen_at', '<', now()->subDays(30));
    }
}

<?php

namespace App\Games\Contracts;

use App\Games\GameResult;

/**
 * Optional, for engines where "the other player wins" isn't enough when someone leaves
 * mid-match (team games). Without it, a lone opponent wins and with several nobody does.
 */
interface DecidesForfeits
{
    /** The outcome when $leaverId leaves the running match. */
    public function forfeitResult(array $state, int $leaverId): GameResult;
}

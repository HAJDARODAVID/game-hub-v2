<?php

namespace App\Http\Controllers;

use App\Models\TvScreen;
use Illuminate\Http\Request;

class TvController extends Controller
{
    /**
     * The TV page. No login: the TV is recognised by the secret token in its cookie,
     * and a new TV gets a screen (and a pairing code) the first time it opens /tv.
     */
    public function show(Request $request)
    {
        $screen = TvScreen::fromToken($request->cookie(TvScreen::COOKIE)) ?? TvScreen::create();

        return response()
            ->view('tv.show', compact('screen'))
            ->withCookie(cookie()->forever(TvScreen::COOKIE, $screen->token, sameSite: 'lax'));
    }
}

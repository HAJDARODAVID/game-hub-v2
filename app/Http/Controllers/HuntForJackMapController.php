<?php

namespace App\Http\Controllers;

use App\Games\HuntForJack\CityMap;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * The Hunt for Jack board artwork as one SVG image. It is large and never changes during a
 * match, so it is served separately (and cached for good under a versioned URL) while the
 * Livewire boards only re-render the pawns on top of it.
 *
 * Public: the TV screen is not logged in, and the image shows nothing secret.
 */
class HuntForJackMapController extends Controller
{
    private const VIEWS = ['games/hunt-for-jack/city.blade.php', 'games/hunt-for-jack/landmark.blade.php'];

    public function __invoke(Request $request): Response
    {
        $version = self::version();

        $svg = Cache::rememberForever("hunt-for-jack-map:{$version}", fn () => view('games.hunt-for-jack.city')->render());

        $response = response($svg, 200, ['Content-Type' => 'image/svg+xml; charset=UTF-8'])->setEtag($version)->setPublic();

        // The URL carries the version: an up-to-date URL can be cached forever
        $request->query('v') === $version
            ? $response->setMaxAge(31536000)->setImmutable()
            : $response->setMaxAge(300);

        $response->isNotModified($request);

        return $response;
    }

    /** Changes whenever the map data or its artwork changes (also after hand edits). */
    public static function version(): string
    {
        $parts = [
            CityMap::VERSION,
            filemtime(app_path('Games/HuntForJack/CityMap.php')),
            filemtime(app_path('Games/HuntForJack/CityMapArt.php')),
        ];
        foreach (self::VIEWS as $view) {
            $parts[] = filemtime(resource_path("views/{$view}"));
        }

        return substr(md5(implode('|', $parts)), 0, 12);
    }
}

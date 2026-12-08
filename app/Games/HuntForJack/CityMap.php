<?php

namespace App\Games\ShadowChase;

/**
 * The city of Shadow Chase: 106 stations joined by taxi streets, bus lines and a metro.
 *
 * Generated once (seed 7) and then kept as fixed data, so every match is played on the
 * same map. Coordinates are in the SVG viewBox (0 0 1300 900). Routes are undirected.
 */
final class CityMap
{
    public const WIDTH = 1300;

    public const HEIGHT = 900;

    /** @var array<int, array{int, int}> station number => [x, y] */
    public const STATIONS = [
        1 => [55, 44],
        2 => [270, 49],
        3 => [343, 44],
        4 => [440, 65],
        5 => [548, 62],
        6 => [670, 42],
        7 => [736, 53],
        8 => [834, 40],
        9 => [1032, 48],
        10 => [1252, 44],
        11 => [42, 157],
        12 => [140, 144],
        13 => [269, 148],
        14 => [347, 160],
        15 => [546, 146],
        16 => [671, 168],
        17 => [763, 136],
        18 => [843, 161],
        19 => [941, 147],
        20 => [1050, 147],
        21 => [1155, 156],
        22 => [1257, 151],
        23 => [39, 246],
        24 => [146, 228],
        25 => [257, 232],
        26 => [347, 259],
        27 => [462, 251],
        28 => [558, 259],
        29 => [660, 270],
        30 => [750, 258],
        31 => [870, 230],
        32 => [935, 242],
        33 => [1057, 254],
        34 => [1253, 238],
        35 => [166, 370],
        36 => [234, 370],
        37 => [348, 365],
        38 => [457, 349],
        39 => [557, 365],
        40 => [665, 334],
        41 => [751, 342],
        42 => [830, 348],
        43 => [932, 361],
        44 => [1063, 349],
        45 => [1146, 334],
        46 => [1258, 343],
        47 => [50, 442],
        48 => [145, 441],
        49 => [263, 435],
        50 => [370, 446],
        51 => [439, 448],
        52 => [551, 441],
        53 => [666, 444],
        54 => [748, 451],
        55 => [833, 448],
        56 => [1063, 462],
        57 => [1150, 467],
        58 => [1237, 458],
        59 => [67, 563],
        60 => [140, 569],
        61 => [338, 536],
        62 => [444, 567],
        63 => [545, 540],
        64 => [638, 549],
        65 => [736, 563],
        66 => [846, 560],
        67 => [965, 555],
        68 => [1063, 560],
        69 => [1156, 555],
        70 => [1250, 544],
        71 => [49, 664],
        72 => [149, 647],
        73 => [270, 654],
        74 => [360, 660],
        75 => [430, 664],
        76 => [561, 661],
        77 => [651, 628],
        78 => [836, 646],
        79 => [945, 648],
        80 => [1069, 630],
        81 => [1137, 652],
        82 => [1264, 655],
        83 => [146, 764],
        84 => [254, 769],
        85 => [336, 734],
        86 => [464, 738],
        87 => [554, 757],
        88 => [648, 734],
        89 => [763, 738],
        90 => [852, 753],
        91 => [946, 735],
        92 => [1029, 762],
        93 => [1158, 766],
        94 => [1249, 729],
        95 => [38, 851],
        96 => [152, 863],
        97 => [251, 871],
        98 => [449, 840],
        99 => [540, 835],
        100 => [651, 867],
        101 => [771, 868],
        102 => [855, 837],
        103 => [956, 847],
        104 => [1068, 860],
        105 => [1170, 865],
        106 => [1254, 835],
    ];

    /**
     * [from, to, transport] with from < to. Metro routes carry a 4th value: how far the
     * drawn curve bends away from the straight line (so it doesn't run over other stations).
     *
     * @var list<array{0: int, 1: int, 2: string, 3?: int}>
     */
    public const ROUTES = [
        [1, 2, 'bus'],
        [1, 2, 'taxi'],
        [1, 11, 'taxi'],
        [1, 12, 'bus'],
        [2, 3, 'taxi'],
        [2, 12, 'bus'],
        [3, 13, 'taxi'],
        [3, 14, 'taxi'],
        [4, 5, 'taxi'],
        [4, 14, 'taxi'],
        [4, 15, 'bus'],
        [4, 15, 'taxi'],
        [4, 27, 'bus'],
        [4, 27, 'taxi'],
        [5, 15, 'taxi'],
        [6, 7, 'taxi'],
        [6, 15, 'bus'],
        [6, 15, 'taxi'],
        [6, 16, 'taxi'],
        [7, 16, 'taxi'],
        [7, 17, 'taxi'],
        [8, 9, 'bus'],
        [8, 9, 'taxi'],
        [8, 17, 'taxi'],
        [8, 18, 'taxi'],
        [8, 19, 'bus'],
        [8, 19, 'taxi'],
        [9, 10, 'bus'],
        [9, 10, 'taxi'],
        [9, 19, 'bus'],
        [9, 19, 'taxi'],
        [10, 22, 'taxi'],
        [11, 12, 'taxi'],
        [11, 23, 'taxi'],
        [12, 13, 'taxi'],
        [12, 15, 'metro', -35],
        [12, 23, 'bus'],
        [12, 24, 'taxi'],
        [12, 25, 'bus'],
        [12, 25, 'taxi'],
        [12, 60, 'metro', 50],
        [14, 26, 'taxi'],
        [14, 27, 'taxi'],
        [15, 27, 'taxi'],
        [15, 28, 'taxi'],
        [15, 41, 'metro', -20],
        [15, 63, 'metro', 35],
        [16, 17, 'taxi'],
        [16, 28, 'taxi'],
        [16, 30, 'taxi'],
        [17, 18, 'taxi'],
        [17, 30, 'taxi'],
        [18, 19, 'taxi'],
        [18, 31, 'taxi'],
        [19, 31, 'bus'],
        [19, 33, 'bus'],
        [19, 34, 'metro', 0],
        [19, 45, 'metro', 35],
        [20, 21, 'taxi'],
        [20, 32, 'taxi'],
        [20, 33, 'taxi'],
        [21, 34, 'taxi'],
        [22, 34, 'taxi'],
        [23, 24, 'taxi'],
        [23, 35, 'taxi'],
        [23, 47, 'bus'],
        [24, 25, 'taxi'],
        [24, 35, 'taxi'],
        [25, 35, 'taxi'],
        [25, 49, 'bus'],
        [26, 38, 'taxi'],
        [27, 28, 'taxi'],
        [27, 37, 'bus'],
        [27, 38, 'taxi'],
        [28, 29, 'taxi'],
        [28, 40, 'taxi'],
        [29, 30, 'taxi'],
        [29, 40, 'taxi'],
        [29, 41, 'bus'],
        [30, 31, 'taxi'],
        [30, 41, 'taxi'],
        [31, 32, 'taxi'],
        [31, 41, 'bus'],
        [31, 42, 'taxi'],
        [32, 33, 'taxi'],
        [33, 43, 'taxi'],
        [33, 44, 'taxi'],
        [33, 45, 'bus'],
        [34, 45, 'bus'],
        [34, 45, 'metro', 0],
        [34, 46, 'taxi'],
        [34, 67, 'metro', -50],
        [35, 36, 'taxi'],
        [35, 47, 'taxi'],
        [36, 48, 'taxi'],
        [36, 49, 'taxi'],
        [37, 38, 'taxi'],
        [37, 49, 'bus'],
        [37, 49, 'taxi'],
        [37, 50, 'taxi'],
        [37, 51, 'bus'],
        [37, 51, 'taxi'],
        [37, 63, 'metro', -35],
        [37, 85, 'metro', 35],
        [38, 51, 'taxi'],
        [39, 52, 'taxi'],
        [39, 53, 'taxi'],
        [40, 53, 'taxi'],
        [41, 42, 'taxi'],
        [41, 53, 'bus'],
        [41, 55, 'bus'],
        [41, 89, 'metro', -35],
        [42, 43, 'taxi'],
        [42, 54, 'taxi'],
        [42, 55, 'taxi'],
        [43, 44, 'taxi'],
        [43, 55, 'taxi'],
        [43, 56, 'taxi'],
        [44, 45, 'taxi'],
        [44, 57, 'taxi'],
        [45, 46, 'taxi'],
        [45, 56, 'bus'],
        [45, 57, 'taxi'],
        [45, 58, 'bus'],
        [45, 58, 'taxi'],
        [46, 58, 'taxi'],
        [47, 48, 'taxi'],
        [47, 60, 'bus'],
        [48, 60, 'taxi'],
        [49, 50, 'taxi'],
        [49, 60, 'bus'],
        [50, 51, 'taxi'],
        [51, 52, 'taxi'],
        [51, 62, 'taxi'],
        [51, 63, 'bus'],
        [52, 53, 'taxi'],
        [53, 54, 'taxi'],
        [53, 63, 'bus'],
        [54, 55, 'taxi'],
        [54, 65, 'taxi'],
        [55, 56, 'bus'],
        [55, 56, 'taxi'],
        [55, 67, 'bus'],
        [56, 57, 'taxi'],
        [56, 67, 'bus'],
        [57, 58, 'taxi'],
        [58, 70, 'taxi'],
        [59, 60, 'taxi'],
        [59, 71, 'taxi'],
        [59, 72, 'taxi'],
        [60, 61, 'taxi'],
        [60, 71, 'bus'],
        [60, 73, 'bus'],
        [60, 85, 'metro', 20],
        [60, 95, 'metro', 0],
        [61, 73, 'taxi'],
        [61, 74, 'taxi'],
        [62, 63, 'taxi'],
        [62, 74, 'taxi'],
        [62, 75, 'taxi'],
        [63, 64, 'taxi'],
        [63, 75, 'bus'],
        [63, 76, 'taxi'],
        [63, 77, 'bus'],
        [63, 85, 'metro', -50],
        [63, 89, 'metro', 35],
        [64, 76, 'taxi'],
        [64, 77, 'taxi'],
        [65, 66, 'taxi'],
        [65, 78, 'taxi'],
        [65, 89, 'taxi'],
        [66, 67, 'taxi'],
        [66, 78, 'taxi'],
        [67, 68, 'taxi'],
        [67, 78, 'bus'],
        [67, 80, 'bus'],
        [67, 80, 'taxi'],
        [67, 93, 'metro', 20],
        [68, 80, 'taxi'],
        [69, 70, 'taxi'],
        [69, 80, 'taxi'],
        [69, 82, 'taxi'],
        [70, 82, 'taxi'],
        [71, 72, 'taxi'],
        [71, 83, 'taxi'],
        [71, 95, 'bus'],
        [71, 95, 'taxi'],
        [72, 73, 'taxi'],
        [72, 83, 'taxi'],
        [72, 84, 'taxi'],
        [73, 74, 'taxi'],
        [73, 85, 'bus'],
        [73, 85, 'taxi'],
        [74, 75, 'taxi'],
        [75, 76, 'taxi'],
        [75, 85, 'bus'],
        [75, 98, 'bus'],
        [76, 77, 'taxi'],
        [76, 86, 'taxi'],
        [76, 88, 'taxi'],
        [77, 78, 'bus'],
        [77, 89, 'bus'],
        [78, 79, 'taxi'],
        [78, 90, 'taxi'],
        [79, 80, 'taxi'],
        [79, 91, 'taxi'],
        [80, 81, 'taxi'],
        [80, 93, 'bus'],
        [80, 104, 'bus'],
        [81, 82, 'taxi'],
        [81, 92, 'taxi'],
        [81, 94, 'taxi'],
        [82, 93, 'bus'],
        [83, 95, 'taxi'],
        [83, 96, 'taxi'],
        [84, 97, 'taxi'],
        [85, 95, 'metro', 80],
        [85, 97, 'taxi'],
        [85, 98, 'bus'],
        [85, 98, 'taxi'],
        [86, 87, 'taxi'],
        [86, 98, 'taxi'],
        [87, 99, 'taxi'],
        [87, 100, 'taxi'],
        [88, 89, 'taxi'],
        [88, 100, 'taxi'],
        [89, 93, 'metro', -50],
        [89, 100, 'bus'],
        [89, 100, 'taxi'],
        [89, 102, 'bus'],
        [90, 91, 'taxi'],
        [90, 102, 'taxi'],
        [91, 92, 'taxi'],
        [91, 103, 'taxi'],
        [92, 93, 'taxi'],
        [92, 103, 'taxi'],
        [92, 104, 'taxi'],
        [93, 94, 'taxi'],
        [93, 104, 'bus'],
        [93, 105, 'taxi'],
        [93, 106, 'bus'],
        [93, 106, 'taxi'],
        [94, 106, 'taxi'],
        [95, 96, 'taxi'],
        [96, 97, 'taxi'],
        [97, 98, 'bus'],
        [97, 98, 'taxi'],
        [98, 99, 'taxi'],
        [99, 100, 'taxi'],
        [100, 101, 'taxi'],
        [101, 102, 'taxi'],
        [102, 103, 'taxi'],
        [103, 104, 'taxi'],
        [104, 105, 'taxi'],
        [105, 106, 'taxi'],
    ];

    /** Decoration only. */
    public const RIVER = 'M-20 516.1 L20 520.9 L60 524.2 L100 525.9 L140 525.7 L180 523.6 L220 520 L260 514.9 L300 508.7 L340 501.9 L380 495 L420 488.5 L460 482.8 L500 478.2 L540 475.3 L580 474 L620 474.6 L660 477 L700 481.1 L740 486.4 L780 492.7 L820 499.6 L860 506.4 L900 512.8 L940 518.3 L980 522.6 L1020 525.2 L1060 526 L1100 525 L1140 522.2 L1180 517.9 L1220 512.3 L1260 505.8 L1300 498.9';

    /** Taxi streets that cross the river: [north station, south station]. */
    public const BRIDGES = [[48, 60], [51, 62], [54, 65], [56, 68], [58, 70]];

    /** @var list<array{int, int, int, int}> [x, y, width, height] */
    public const PARKS = [
            [272, 172, 56, 56],
            [872, 672, 56, 56],
            [472, 772, 56, 56],
            [1072, 72, 56, 56],
            [672, 272, 56, 56],
    ];

    /** @var array<int, list<array{int, string}>>|null station => [[neighbour, transport], ...] */
    private static ?array $adjacency = null;

    /** @return array<int, list<array{int, string}>> */
    public static function adjacency(): array
    {
        if (self::$adjacency !== null) {
            return self::$adjacency;
        }

        $adjacency = array_fill_keys(array_keys(self::STATIONS), []);
        foreach (self::ROUTES as $route) {
            [$a, $b, $transport] = $route;
            $adjacency[$a][] = [$b, $transport];
            $adjacency[$b][] = [$a, $transport];
        }

        return self::$adjacency = $adjacency;
    }

    /** @return list<array{int, string}> [[neighbour, transport], ...] */
    public static function routesFrom(int $station): array
    {
        return self::adjacency()[$station] ?? [];
    }

    public static function has(int $station): bool
    {
        return isset(self::STATIONS[$station]);
    }

    /** @return list<string> transports that serve a station, e.g. ['taxi', 'bus'] */
    public static function transportsAt(int $station): array
    {
        return array_values(array_unique(array_column(self::routesFrom($station), 1)));
    }

    /** SVG path for a route: straight, or a gentle curve for metro lines. */
    public static function routePath(array $route): string
    {
        [$ax, $ay] = self::STATIONS[$route[0]];
        [$bx, $by] = self::STATIONS[$route[1]];
        $bend = $route[3] ?? 0;

        if ($bend === 0) {
            return "M{$ax} {$ay} L{$bx} {$by}";
        }

        $length = hypot($bx - $ax, $by - $ay);
        $cx = round(($ax + $bx) / 2 - ($by - $ay) / $length * $bend * 2, 1);
        $cy = round(($ay + $by) / 2 + ($bx - $ax) / $length * $bend * 2, 1);

        return "M{$ax} {$ay} Q{$cx} {$cy} {$bx} {$by}";
    }
}

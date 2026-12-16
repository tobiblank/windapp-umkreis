<?php
/**
 * Karte der Rangliste (seit 7.11.2026): Regionen als Punkte, eingefaerbt nach
 * der Chance am gewaehlten Tag, auf einer eigenen SVG-Grundlage (karte.svg aus
 * Natural Earth, tools/karte_bauen.py). Keine fremden Kachelserver.
 *
 * Projektion wie in tools/karte_bauen.py: Mercator, KARTE_K Einheiten je
 * Laengengrad, Ursprung (KARTE_LON0, KARTE_LAT_MAX) oben links.
 */

const KARTE_LON0 = -20.0;
const KARTE_LAT_MAX = 64.0;
const KARTE_K = 10.0;
const KARTE_BREITE = 560.0;      // (36 - -20) * K
const KARTE_HOEHE = 614.3;       // bis 22 Grad Nord
const KARTE_SEITE = 1.1;         // Hoehe : Breite des Ausschnitts (etwas hoeher als breit, fuers Handy)
const KARTE_MIN_GRAD = 2.5;      // kleinster Ausschnitt, in Laengengraden

const KARTE_PFEIL_AB_KN = 3;   // darunter keine Windrichtung auf der Landkarte (wie ammerseewind.de)
const ANKUNFT_PALME_BIS_BREITE = 46.0;   // Maennchen-Animation: Palme am Ziel nur am Meer suedlich davon, sonst Windsack

/**
 * Farbskala fuer Windstaerke (seit 8.11.2026, aus ammerseewind.de/farben.php):
 * angelehnt an Windy, blau leicht, gruen ab etwa 10 kn, ueber gelb und orange
 * zu rot, violett ab etwa 40 kn. Nur fuer Windstaerke; die Chance behaelt ihre
 * eigenen Farben (go, maybe, no).
 */
const WINDSKALA = [
    0  => [96, 120, 205],
    6  => [64, 160, 215],
    10 => [56, 190, 130],
    14 => [110, 205, 70],
    17 => [225, 212, 60],
    21 => [245, 160, 50],
    26 => [236, 88, 62],
    32 => [205, 64, 140],
    40 => [150, 90, 215],
    50 => [120, 70, 185],
];

/** CSS-Farbe fuer eine Windstaerke in kn, fliessend zwischen den Stuetzstellen */
function windfarbe(float $kn): string
{
    $stellen = array_keys(WINDSKALA);
    $c = WINDSKALA[end($stellen)];
    if ($kn <= $stellen[0]) {
        $c = WINDSKALA[$stellen[0]];
    } else {
        for ($i = 1; $i < count($stellen); $i++) {
            [$a, $b] = [$stellen[$i - 1], $stellen[$i]];
            if ($kn <= $b) {
                $t = ($kn - $a) / ($b - $a);
                $c = array_map(fn($x, $y) => (int)round($x + ($y - $x) * $t), WINDSKALA[$a], WINDSKALA[$b]);
                break;
            }
        }
    }
    return "rgb($c[0], $c[1], $c[2])";
}

/**
 * Farbskala fuer Neuschnee in cm (seit 9.11.2026, Schnee-Karte): grau ohne Schnee,
 * hellblau ab wenigen cm, kraeftiges Blau um 10 cm, ueber Indigo zu Violett und
 * Magenta ab 50 cm, aehnlich gaengigen Neuschneekarten. Blau bleibt "guter Schnee",
 * nie "sicher"; die Lawinenstufe hat ihre eigenen Farben.
 */
const SCHNEESKALA = [
    0   => [128, 146, 156],
    1   => [150, 196, 226],
    5   => [96, 168, 236],
    10  => [52, 120, 222],
    20  => [64, 72, 200],
    35  => [124, 64, 204],
    50  => [188, 70, 186],
    80  => [226, 96, 160],
];
const SCHNEESKALA_LEGENDE_BIS = 50;

/** Farbe fuer Neuschnee in cm, fliessend zwischen den Stuetzstellen (wie windfarbe) */
function schneefarbe_rgb(float $cm): array
{
    $stellen = array_keys(SCHNEESKALA);
    if ($cm <= $stellen[0]) {
        return SCHNEESKALA[$stellen[0]];
    }
    for ($i = 1; $i < count($stellen); $i++) {
        [$a, $b] = [$stellen[$i - 1], $stellen[$i]];
        if ($cm <= $b) {
            $t = ($cm - $a) / ($b - $a);
            return array_map(fn($x, $y) => (int)round($x + ($y - $x) * $t), SCHNEESKALA[$a], SCHNEESKALA[$b]);
        }
    }
    return SCHNEESKALA[end($stellen)];
}

function schneefarbe(float $cm): string
{
    $c = schneefarbe_rgb($cm);
    return "rgb($c[0], $c[1], $c[2])";
}

/** Ist die Farbe hell genug, dass die Zahl darauf dunkel stehen muss? (relative Helligkeit) */
function schneefarbe_hell(float $cm): bool
{
    [$r, $g, $b] = array_map(function (int $v): float {
        $v /= 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, schneefarbe_rgb($cm));
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.3;
}

/** Legende als Farbverlauf 0-50 cm mit Marken */
function schneeskala_legende(): string
{
    $bis = SCHNEESKALA_LEGENDE_BIS;
    $teile = [];
    for ($cm = 0; $cm <= $bis; $cm += 1) {
        $teile[] = schneefarbe((float)$cm) . ' ' . round($cm / $bis * 100, 1) . '%';
    }
    $html = '<div class="windskala schneeskala" aria-hidden="true"><div class="verlauf" style="background: linear-gradient(to right, '
          . implode(', ', $teile) . ')"></div><div class="marken">';
    foreach ([0, 10, 20, 35, 50] as $m) {
        $html .= '<span style="left: ' . ($m / $bis * 100) . '%">' . $m . ($m === $bis ? '+ cm' : '') . '</span>';
    }
    return $html . '</div></div>';
}

/**
 * Farbskala fuer die Schneehoehe in cm (seit 18.11.2026, Flaeche der Schnee-Karte), seit 15.12.2026
 * mehrfarbig und logarithmisch wie bei Windy (Wunsch Tobias: die tuerkise lineare Skala 0-250 cm
 * zeigte im Fruehwinter fast nur einen Ton). Gruen ueber Gelb und Orange zu Rot, bewusst ohne das
 * Blau-Violett des Neuschnees, damit Flaeche und Punkte (Neuschnee) nicht verwechselt werden.
 * Zwischen den Stuetzstellen fliessend auf der log-Skala. Unter SCHNEEHOEHE_AB keine Farbe.
 */
const SCHNEEHOEHE_SKALA = [
    2   => [196, 226, 220],
    5   => [128, 208, 196],
    10  => [72, 184, 164],
    20  => [64, 166, 96],
    50  => [156, 196, 56],
    100 => [238, 204, 52],
    150 => [240, 148, 44],
    200 => [222, 86, 48],
    300 => [168, 40, 76],
];
const SCHNEEHOEHE_AB = 2;
const SCHNEEHOEHE_LEGENDE_MARKEN = [2, 5, 10, 20, 50, 100, 300];   // 200 stuende zu nah an "300+ cm"

/** Schneehoehe in cm als [r, g, b], fliessend zwischen den Stuetzstellen auf der log-Skala */
function schneehoehe_rgb(float $cm): array
{
    $stellen = array_keys(SCHNEEHOEHE_SKALA);
    if ($cm <= $stellen[0]) {
        return SCHNEEHOEHE_SKALA[$stellen[0]];
    }
    for ($i = 1; $i < count($stellen); $i++) {
        [$a, $b] = [$stellen[$i - 1], $stellen[$i]];
        if ($cm <= $b) {
            $t = log($cm / $a) / log($b / $a);
            return array_map(fn($x, $y) => (int)round($x + ($y - $x) * $t), SCHNEEHOEHE_SKALA[$a], SCHNEEHOEHE_SKALA[$b]);
        }
    }
    return SCHNEEHOEHE_SKALA[end($stellen)];
}

function schneehoehe_farbe(float $cm): string
{
    $c = schneehoehe_rgb($cm);
    return "rgb($c[0], $c[1], $c[2])";
}

/** Ist die Schneehoehen-Farbe hell genug, dass die Zahl darauf dunkel stehen muss? */
function schneehoehe_hell(float $cm): bool
{
    [$r, $g, $b] = array_map(function (int $v): float {
        $v /= 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, schneehoehe_rgb($cm));
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.3;
}

/**
 * Kartenpunkt bei Prioritaet Schneehoehe (seit 16.12.2026, Wunsch Tobias): statt des Neuschnees
 * ein Kaestchen mit zwei Zahlen, oben die Schneehoehe am Berg, unten im Tal, jede Haelfte in der
 * Farbe der Schneehoehen-Skala (dieselbe wie die Flaeche). Ohne Wert oder unter SCHNEEHOEHE_AB
 * grau. Rueckgabe: SVG-Teile ohne <a>, Mitte bei ($x, $y). $schneit: data-schneit fuer den Rand.
 */
const HS_MARKE_HALB = [1.25, 1.3];   // halbe Breite und Hoehe des Kaestchens in $rp

function hs_marke_svg(float $x, float $y, float $rp, ?int $berg, ?int $tal, string $schneit = ''): string
{
    $w = $rp * 2 * HS_MARKE_HALB[0];
    $hh = $rp * HS_MARKE_HALB[1];  // Hoehe einer Haelfte
    $rr = $rp * 0.45;              // Eckenradius
    [$l, $o] = [$x - $w / 2, $y - $hh];
    $f = fn(float $v): string => (string)round($v, 2);
    $haelfte = function (?int $cm, bool $oben) use ($l, $o, $w, $hh, $rr, $y, $f): string {
        $mit = $cm !== null && $cm >= SCHNEEHOEHE_AB;
        $stil = $mit ? ' style="fill: ' . schneehoehe_farbe((float)$cm) . '"' : '';
        // Pfad mit runden Ecken nur aussen (oben bzw. unten)
        $d = $oben
            ? 'M' . $f($l) . ',' . $f($y) . 'V' . $f($o + $rr) . 'Q' . $f($l) . ',' . $f($o) . ' ' . $f($l + $rr) . ',' . $f($o)
              . 'H' . $f($l + $w - $rr) . 'Q' . $f($l + $w) . ',' . $f($o) . ' ' . $f($l + $w) . ',' . $f($o + $rr) . 'V' . $f($y) . 'Z'
            : 'M' . $f($l) . ',' . $f($y) . 'V' . $f($y + $hh - $rr) . 'Q' . $f($l) . ',' . $f($y + $hh) . ' ' . $f($l + $rr) . ',' . $f($y + $hh)
              . 'H' . $f($l + $w - $rr) . 'Q' . $f($l + $w) . ',' . $f($y + $hh) . ' ' . $f($l + $w) . ',' . $f($y + $hh - $rr) . 'V' . $f($y) . 'Z';
        return '<path class="hs-teil' . ($mit ? '' : ' ohne') . '" d="' . $d . '"' . $stil . '/>';
    };
    $zahl = function (?int $cm, float $ty, float $gr) use ($x, $f): string {
        $dunkel = $cm !== null && $cm >= SCHNEEHOEHE_AB && schneehoehe_hell((float)$cm);
        return '<text class="hszahl' . ($dunkel ? ' dunkel' : '') . '" x="' . $f($x) . '" y="' . $f($ty) . '" font-size="' . $f($gr) . '">'
             . ($cm === null ? '–' : number_format($cm, 0, ',', '.')) . '</text>';
    };
    return $haelfte($berg, true) . $haelfte($tal, false)
         // fill="none" auch als Attribut: ohne (noch nicht geladenes) CSS waere das Kaestchen schwarz
         . '<rect class="hs-rand" fill="none" stroke="#ffffff" x="' . $f($l) . '" y="' . $f($o) . '" width="' . $f($w) . '" height="' . $f(2 * $hh) . '" rx="' . $f($rr) . '"'
         . ($schneit !== '' ? ' data-schneit="' . $schneit . '"' : '') . '/>'
         . '<line class="hs-trenn" stroke="#10222b" x1="' . $f($l) . '" y1="' . $f($y) . '" x2="' . $f($l + $w) . '" y2="' . $f($y) . '"/>'
         . $zahl($berg, $y - $hh * 0.27, $rp * 1.0) . $zahl($tal, $y + $hh * 0.73, $rp * 0.95);
}

/** Legende der Schneehoehe als Farbverlauf 2-300 cm, logarithmisch, mit Marken */
function schneehoehe_legende(): string
{
    $m = SCHNEEHOEHE_LEGENDE_MARKEN;
    [$von, $bis] = [log($m[0]), log(end($m))];
    $pos = fn(float $cm): float => round((log($cm) - $von) / ($bis - $von) * 100, 1);
    $teile = [];
    for ($i = 0; $i <= 40; $i++) {
        $cm = exp($von + ($bis - $von) * $i / 40);
        $teile[] = schneehoehe_farbe($cm) . ' ' . $pos($cm) . '%';
    }
    $html = '<div class="windskala hsskala" aria-hidden="true"><div class="verlauf" style="background: linear-gradient(to right, '
          . implode(', ', $teile) . ')"></div><div class="marken">';
    foreach ($m as $cm) {
        $html .= '<span style="left: ' . $pos($cm) . '%">' . $cm . ($cm === end($m) ? '+ cm' : '') . '</span>';
    }
    return $html . '</div></div>';
}

/**
 * Raster als weiches Bild (seit 15.12.2026, vorher weichgezeichnete Rechtecke je Zelle): die Werte
 * werden zwischen den Zellmitten bilinear verteilt (RASTER_FEIN Pixel je Zelle) und erst dann
 * gefaerbt, wie bei Windy. Wuerde man die Farben mischen, entstuenden auf einer mehrfarbigen
 * Skala Toene, die es auf ihr nicht gibt. Bringt keine neue Information, nur keine Kanten.
 * Zellen ohne Wert zaehlen nicht mit; zum Rand der Daten und unter $ab wird es durchsichtig.
 * Zeilen in Mercator-Hoehe, damit das Bild auf der Karte (SVG und MapLibre) lagerichtig liegt.
 *
 * $zellen: Liste [Breite, Laenge, Wert|null] im Gitter $schritt; $farbe: fn(float): [r, g, b]
 * Rueckgabe ['url' => data:-PNG, 'nw' => [Breite, Laenge], 'so' => [Breite, Laenge]] (Bildecken)
 * oder null ohne Wert ab $ab.
 */
const RASTER_FEIN = 6;

function raster_bild(array $zellen, float $schritt, callable $farbe, float $ab, int $fein = RASTER_FEIN): ?array
{
    $zellen = array_values(array_filter($zellen, fn($c) => $c[2] !== null));
    if (!$zellen || max(array_column($zellen, 2)) < $ab) {
        return null;
    }
    [$la0, $la1] = [min(array_column($zellen, 0)), max(array_column($zellen, 0))];
    [$lo0, $lo1] = [min(array_column($zellen, 1)), max(array_column($zellen, 1))];
    $nz = (int)round(($la1 - $la0) / $schritt) + 1;
    $ns = (int)round(($lo1 - $lo0) / $schritt) + 1;
    $wert = [];
    foreach ($zellen as [$la, $lo, $v]) {
        $wert[(int)round(($la1 - $la) / $schritt)][(int)round(($lo - $lo0) / $schritt)] = (float)$v;
    }
    $h2 = $schritt / 2;
    [$nord, $sued] = [$la1 + $h2, $la0 - $h2];
    [$mN, $mS] = [karte_merc($nord), karte_merc($sued)];
    $w = $ns * $fein;
    $h = $nz * $fein;
    $png = '';
    for ($py = 0; $py < $h; $py++) {
        // Breite dieser Pixelzeile aus der Mercator-Hoehe, dann Lage zwischen den Zellmitten
        $lat = rad2deg(2 * atan(exp(deg2rad($mN + ($mS - $mN) * ($py + 0.5) / $h))) - M_PI / 2);   // karte_merc rechnet in Grad
        $gy = max(0.0, min($nz - 1.0, ($nord - $lat) / $schritt - 0.5));
        $z0 = (int)floor($gy);
        $z1 = min($nz - 1, $z0 + 1);
        $ty = $gy - $z0;
        $zeile = "\0";
        for ($px = 0; $px < $w; $px++) {
            $gx = max(0.0, min($ns - 1.0, ($px + 0.5) / $fein - 0.5));
            $s0 = (int)floor($gx);
            $s1 = min($ns - 1, $s0 + 1);
            $tx = $gx - $s0;
            $summe = 0.0;
            $gewicht = 0.0;
            foreach ([[$z0, $s0, (1 - $ty) * (1 - $tx)], [$z0, $s1, (1 - $ty) * $tx], [$z1, $s0, $ty * (1 - $tx)], [$z1, $s1, $ty * $tx]] as [$zi, $si, $g]) {
                if ($g > 0 && isset($wert[$zi][$si])) {
                    $summe += $wert[$zi][$si] * $g;
                    $gewicht += $g;
                }
            }
            if ($gewicht <= 0) {
                $zeile .= "\0\0\0\0";
                continue;
            }
            $v = $summe / $gewicht;
            // weicher Rand: zur Datenkante hin und knapp unter der Schwelle durchsichtig
            $a = min(1.0, max(0.0, ($gewicht - 0.15) / 0.6)) * min(1.0, max(0.0, ($v - $ab / 2) / ($ab / 2)));
            $a = $a * $a * (3 - 2 * $a);
            $c = $farbe(max($v, $ab));
            $zeile .= chr($c[0]) . chr($c[1]) . chr($c[2]) . chr((int)round($a * 255));
        }
        $png .= $zeile;
    }
    return ['url' => 'data:image/png;base64,' . base64_encode(png_rgba($w, $h, $png)),
            'nw' => [round($nord, 4), round($lo0 - $h2, 4)], 'so' => [round($sued, 4), round($lo1 + $h2, 4)]];
}

/** Kleines PNG (RGBA, 8 Bit) ohne GD: $daten = je Zeile ein Filterbyte (0) und w*4 Bytes */
function png_rgba(int $w, int $h, string $daten): string
{
    $teil = fn(string $typ, string $d): string => pack('N', strlen($d)) . $typ . $d . pack('N', crc32($typ . $d));
    return "\x89PNG\r\n\x1a\n" . $teil('IHDR', pack('NNCCCCC', $w, $h, 8, 6, 0, 0, 0)) . $teil('IDAT', gzcompress($daten, 9)) . $teil('IEND', '');
}

/**
 * Beide Flaechen der Schnee-Karte als Bilder (raster_bild): Neuschnee = Summe ueber $neuTage,
 * Schneehoehe am Tag $hsTag. Rueckgabe ['neu' => Bild|null, 'hs' => Bild|null].
 */
function schnee_raster_bilder(?array $raster, array $neuTage, ?string $hsTag): array
{
    $neu = [];
    $hs = [];
    foreach ($raster['zellen'] ?? [] as $z) {
        $w = array_intersect_key($z['neu'], array_flip($neuTage));
        $neu[] = [$z['latitude'], $z['longitude'], $w ? array_sum($w) : null];
        $hs[] = [$z['latitude'], $z['longitude'], $hsTag !== null ? ($z['hs'][$hsTag] ?? null) : null];
    }
    return ['neu' => raster_bild($neu, SCHNEE_RASTER_SCHRITT, 'schneefarbe_rgb', 0.5),
            'hs' => raster_bild($hs, SCHNEE_RASTER_SCHRITT, 'schneehoehe_rgb', SCHNEEHOEHE_AB)];
}

/** Bild aus raster_bild als <image> in der SVG-Karte */
function raster_bild_svg(?array $bild, string $klasse): string
{
    if (!$bild) {
        return '';
    }
    $a = karte_punkt($bild['nw'][0], $bild['nw'][1]);
    $b = karte_punkt($bild['so'][0], $bild['so'][1]);
    return sprintf('<image class="%s" href="%s" x="%.2f" y="%.2f" width="%.2f" height="%.2f" preserveAspectRatio="none"/>',
                   $klasse, $bild['url'], $a[0], $a[1], $b[0] - $a[0], $b[1] - $a[1]);
}

/**
 * Lage eines Relief-Bilds aus seiner json (tools/relief_bauen.py): [Datei, Ecke oben links,
 * Ecke unten rechts in Kartenkoordinaten, Breite des weichen Rands in Kartenkoordinaten],
 * oder null ohne Bild.
 */
function relief_lage(string $dir, string $json): ?array
{
    $meta = json_decode((string)@file_get_contents("$dir/$json"), true);
    if (!is_array($meta) || !isset($meta['datei'], $meta['z'], $meta['x'], $meta['y']) || !is_file("$dir/{$meta['datei']}")) {
        return null;
    }
    $n = 2 ** (int)$meta['z'];
    $lon = fn(int $x): float => $x / $n * 360 - 180;
    $lat = fn(int $y): float => rad2deg(atan(sinh(M_PI * (1 - 2 * $y / $n))));
    $a = karte_punkt($lat((int)$meta['y'][0]), $lon((int)$meta['x'][0]));
    $b = karte_punkt($lat((int)$meta['y'][1] + 1), $lon((int)$meta['x'][1] + 1));
    $px = 256 * ((int)$meta['x'][1] - (int)$meta['x'][0] + 1);
    return [$meta['datei'], $a, $b, (float)($meta['rand_px'] ?? 80) / $px * ($b[0] - $a[0])];
}

/**
 * Hangschatten (seit 18.11.2026 Schnee-Karte, seit 7.12.2026 auch Wind-Karte): Bilder aus
 * tools/relief_bauen.py (Action "Relief bauen"), Lage der Ecken in der json als Kacheln
 * (Web-Mercator, wie karte.svg, daher nur verschieben und strecken). Ohne Bild oder
 * ausserhalb des Ausschnitts: ''. $jsons fein vor grob: Deckt ein feines Bild den Ausschnitt
 * ganz ab, nur dieses. Sonst das grobe als Grund und die feinen darueber; unter den feinen
 * ist das grobe ausgespart (Maske mit weichem Rand wie der Rand der feinen Bilder), damit
 * sich die Schatten nicht doppeln.
 */
function relief_svg(array $ausschnitt, ?string $dir = null, array $jsons = ['relief.json']): string
{
    $dir ??= dirname(__DIR__);
    [$vx, $vy, $vw, $vh] = $ausschnitt;
    $treffer = [];
    foreach ($jsons as $json) {
        $l = relief_lage($dir, $json);
        if (!$l) {
            continue;
        }
        [, $a, $b] = $l;
        if ($b[0] < $vx || $a[0] > $vx + $vw || $b[1] < $vy || $a[1] > $vy + $vh) {
            continue;
        }
        $treffer[] = $l;
        if ($a[0] <= $vx && $a[1] <= $vy && $b[0] >= $vx + $vw && $b[1] >= $vy + $vh) {
            break;                                  // deckt ganz ab: nichts Groeberes noetig
        }
    }
    if (!$treffer) {
        return '';
    }
    $bild = function (array $l, string $extra = '') use ($dir): string {
        [$datei, $a, $b] = $l;
        $href = $datei . '?v=' . filemtime("$dir/$datei");
        return sprintf('<image class="relief" href="%s" x="%.3f" y="%.3f" width="%.3f" height="%.3f" preserveAspectRatio="none"%s/>',
                       htmlspecialchars($href), $a[0], $a[1], $b[0] - $a[0], $b[1] - $a[1], $extra);
    };
    $grund = array_pop($treffer);
    if (!$treffer) {
        return $bild($grund);
    }
    $loecher = '';
    foreach ($treffer as [, $a, $b, $rand]) {
        $loecher .= sprintf('<rect x="%.3f" y="%.3f" width="%.3f" height="%.3f" fill="#000" filter="url(#relief-weich)"/>',
                            $a[0] + $rand / 2, $a[1] + $rand / 2, $b[0] - $a[0] - $rand, $b[1] - $a[1] - $rand);
    }
    $rand = max(array_column($treffer, 3));
    $flaeche = sprintf('x="%.3f" y="%.3f" width="%.3f" height="%.3f"',
                       $grund[1][0], $grund[1][1], $grund[2][0] - $grund[1][0], $grund[2][1] - $grund[1][1]);
    $html = sprintf('<defs><filter id="relief-weich" x="-20%%" y="-20%%" width="140%%" height="140%%"><feGaussianBlur stdDeviation="%.3f"/></filter>', $rand / 4)
          . '<mask id="relief-maske" maskUnits="userSpaceOnUse" ' . $flaeche . '><rect ' . $flaeche . ' fill="#fff"/>' . $loecher . '</mask></defs>';
    $html .= $bild($grund, ' mask="url(#relief-maske)"');
    foreach (array_reverse($treffer) as $l) {
        $html .= $bild($l);
    }
    return $html;
}

/**
 * Grosse, zoombare Karte im Schnee-Modus (seit 7.12.2026, karte/zoomkarte.js). Die Kartendaten
 * baut die Action "Karte bauen" fuer ZOOMKARTE_GEBIET (Laenge, Breite: West, Sued, Ost, Nord) und
 * legt sie nach <WEB_DIR>/karte/; ohne ZOOMKARTE_DATEI zeigt die Seite keinen Knopf.
 */
const ZOOMKARTE_GEBIET = [9.3, 45.9, 15.1, 48.2];   // wie GEBIET in .github/workflows/karte-bauen.yml
const ZOOMKARTE_DATEI = 'karte/daten/basis.pmtiles';
const ZOOMKARTE_DEM_MAXZOOM = 12;                   // hoechste Zoomstufe der Hoehen (gelaende.pmtiles)
const ZOOMKARTE_REGION_ZOOM = 11.5;                 // Detailseite: Zoom um den Vorhersagepunkt (rund 30 km breit am Handy)

/**
 * Flaechen fuer die grosse Karte (seit 15.12.2026 dieselben Bilder wie auf der kleinen Karte,
 * vorher ein Pixel je Zelle): je Flaeche [url, Ecken fuer die MapLibre-Bildquelle] oder null.
 */
function zoomkarte_bilder(array $bilder): array
{
    return array_map(fn($b) => $b === null ? null : ['url' => $b['url'], 'ecken' => [
        [$b['nw'][1], $b['nw'][0]], [$b['so'][1], $b['nw'][0]], [$b['so'][1], $b['so'][0]], [$b['nw'][1], $b['so'][0]]]], $bilder);
}

/** Region als GeoJSON-Punkt fuer die grosse Karte; $neu null = ohne Wert (weisser Punkt) */
function zoomkarte_region(array $region, ?float $neu, bool $geht, string $link, float $rang = 0, ?array $hs = null): array
{
    if ($hs !== null) {
        // Prioritaet Schneehoehe (seit 16.12.2026): zwei Zeilen Berg/Tal, Farbe nach dem Berg
        $berg = $hs['berg'];
        $mit = $berg !== null && $berg >= SCHNEEHOEHE_AB;
        $t = fn(?int $cm): string => $cm === null ? '–' : number_format($cm, 0, ',', '.');
        return ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [(float)$region['punkt'][1], (float)$region['punkt'][0]]],
                'properties' => ['name' => $region['name'], 'link' => $link, 'geht' => $geht, 'rang' => $rang, 'zahl' => true, 'r' => 17,
                                 'cm' => $t($berg) . "\n" . $t($hs['tal']),
                                 'farbe' => $mit ? schneehoehe_farbe((float)$berg) : null, 'hell' => !$mit || schneehoehe_hell((float)$berg)]];
    }
    return ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [(float)$region['punkt'][1], (float)$region['punkt'][0]]],
            'properties' => ['name' => $region['name'], 'link' => $link, 'geht' => $geht, 'rang' => $rang,
                             'zahl' => $neu !== null && $neu >= 0.5, 'cm' => $neu === null ? '' : number_format(round($neu), 0, ',', '.'),
                             'farbe' => $neu === null ? null : schneefarbe($neu), 'hell' => $neu !== null && $neu >= 0.5 && schneefarbe_hell($neu)]];
}

/** Daten der grossen Karte als <script type="application/json" id="zoomkarte-daten"> */
function zoomkarte_json_html(array $d): string
{
    return '<script type="application/json" id="zoomkarte-daten">'
         . str_replace('</', '<\\/', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</script>';
}

/** Wahl unter der grossen Karte: Flaeche, Hangschatten, Hoehenlinien, 3D */
function zoomkarte_wahl_html(bool $mitHs): string
{
    return '<div class="zoomkarte-wahl"><span class="leise klein">Fläche</span> '
         . '<button type="button" class="feldknopf" data-zfeld="neu" aria-pressed="true">Neuschnee</button> '
         . ($mitHs ? '<button type="button" class="feldknopf" data-zfeld="hs" aria-pressed="false">Schneehöhe</button> ' : '')
         . '<button type="button" class="feldknopf" data-zfeld="aus" aria-pressed="false">aus</button><br>'
         . '<label><input type="checkbox" id="zw-schatten" checked> Hangschatten</label> '
         . '<label><input type="checkbox" id="zw-linien" checked> Höhenlinien</label> '
         . '<label><input type="checkbox" id="zw-3d"> 3D</label></div>';
}

/** "rgb(1, 2, 3)" oder "#rrggbb" als [r, g, b] */
function farbe_rgb(string $farbe): array
{
    if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $farbe, $m)) {
        return [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])];
    }
    preg_match_all('/\d+/', $farbe, $m);
    return array_map('intval', array_slice($m[0], 0, 3));
}

/** Legende als Farbverlauf 0-40 kn mit Marken */
function windskala_legende(): string
{
    $teile = [];
    for ($kn = 0; $kn <= 40; $kn += 2) {
        $teile[] = windfarbe((float)$kn) . ' ' . round($kn / 40 * 100, 1) . '%';
    }
    $html = '<div class="windskala" aria-hidden="true"><div class="verlauf" style="background: linear-gradient(to right, '
          . implode(', ', $teile) . ')"></div><div class="marken">';
    foreach ([0, 10, 20, 30, 40] as $m) {
        $html .= '<span style="left: ' . ($m / 40 * 100) . '%">' . $m . ($m === 40 ? ' kn' : '') . '</span>';
    }
    return $html . '</div></div>';
}

function karte_merc(float $lat): float
{
    return rad2deg(log(tan(M_PI / 4 + deg2rad($lat) / 2)));
}

/** [x, y] in Karteneinheiten */
function karte_punkt(float $lat, float $lon): array
{
    return [($lon - KARTE_LON0) * KARTE_K, (karte_merc(KARTE_LAT_MAX) - karte_merc($lat)) * KARTE_K];
}

/** Radius eines Kreises von $km um $lat in Karteneinheiten (Mercator ist oertlich winkeltreu) */
function karte_km(float $km, float $lat): float
{
    return $km / (111.32 * cos(deg2rad($lat))) * KARTE_K;
}

/**
 * Ausschnitt [x, y, breite, hoehe] um alle Punkte, mit Rand, im Seitenverhaeltnis
 * KARTE_SEITE und nicht groesser als die Grundlage.
 * $punkte: Liste von [x, y]
 */
function karte_ausschnitt(array $punkte): array
{
    $xs = array_column($punkte, 0);
    $ys = array_column($punkte, 1);
    [$x0, $x1, $y0, $y1] = [min($xs), max($xs), min($ys), max($ys)];
    $w = max($x1 - $x0, KARTE_MIN_GRAD * KARTE_K);
    $h = max($y1 - $y0, KARTE_MIN_GRAD * KARTE_K);
    $w *= 1.2;   // Rand fuer die Punkte am Rand
    $h *= 1.2;
    if ($h / $w < KARTE_SEITE) {
        $h = $w * KARTE_SEITE;
    } else {
        $w = $h / KARTE_SEITE;
    }
    if ($w > KARTE_BREITE) {
        $w = KARTE_BREITE;
        $h = $w * KARTE_SEITE;
    }
    if ($h > KARTE_HOEHE) {
        $h = KARTE_HOEHE;
        $w = $h / KARTE_SEITE;
    }
    $cx = ($x0 + $x1) / 2;
    $cy = ($y0 + $y1) / 2;
    $x = min(max($cx - $w / 2, 0), KARTE_BREITE - $w);
    $y = min(max($cy - $h / 2, 0), KARTE_HOEHE - $h);
    return [round($x, 1), round($y, 1), round($w, 1), round($h, 1)];
}

/**
 * Namen an die Punkte setzen, ohne dass sie sich ueberlappen: die besten zuerst,
 * rechts vom Punkt, sonst links, sonst ohne Namen. Breite grob geschaetzt
 * (0,55 x Schriftgroesse je Zeichen). Seit 9.11.2026 kein Name direkt ueber oder unter
 * einem fremden Punkt (senkrechter Abstand zur Mitte mindestens KARTE_NAME_UNTER x $rp):
 * so las sich Silvaplana als Name des Reschensees. Seitlich reicht KARTE_NAME_SEITE x $rp.
 * $punkte: [schluessel => ['xy' => [x, y], 'name' => string, 'rang' => float]]
 * Rueckgabe [schluessel => 'rechts' | 'links'], fehlend = kein Name.
 * $boxen bekommt die Flaechen der gesetzten Namen (fuer karte_orte()); $vorbelegt sind schon
 * belegte Flaechen (feste Orte im Schnee-Modus, seit 10.11.2026).
 */
const KARTE_NAME_UNTER = 1.8;  // fremder Punkt ueber/unter dem Namen: Mindestabstand zur Mitte, in Punktgroessen
const KARTE_NAME_SEITE = 1.0;  // fremder Punkt seitlich vom Namen

function karte_namen(array $punkte, float $rp, array $ausschnitt, ?array &$boxen = null, array $vorbelegt = []): array
{
    [$vx, $vy, $vw, $vh] = $ausschnitt;
    $schrift = $rp;
    uasort($punkte, fn($a, $b) => $b['rang'] <=> $a['rang']);
    // Belegte Flaechen: zuerst alle Punkte, dann die gesetzten Namen
    $belegt = $vorbelegt;
    foreach ($punkte as $p) {
        [$hx, $hy] = $p['halb'] ?? [$rp, $rp];   // seit 16.12.2026: Kaestchen bei Prioritaet Schneehoehe
        $belegt[] = [$p['xy'][0] - $hx, $p['xy'][1] - $hy, $p['xy'][0] + $hx, $p['xy'][1] + $hy];
    }
    // Liegt ein fremder Punkt zu nah am Namen? Ueber/unter dem Namen strenger als seitlich
    $zuNah = function (array $box, array $xy) use ($rp): bool {
        $dx = max($box[0] - $xy[0], 0, $xy[0] - $box[2]);
        $dy = max($box[1] - $xy[1], 0, $xy[1] - $box[3]);
        return $dx == 0 ? $dy < KARTE_NAME_UNTER * $rp : hypot($dx, $dy) < KARTE_NAME_SEITE * $rp;
    };
    $out = [];
    foreach ($punkte as $k => $p) {
        $b = mb_strlen($p['name']) * 0.55 * $schrift;
        [$x, $y] = $p['xy'];
        $ab = ($p['halb'][0] ?? $rp) + $rp * 0.3;
        $kandidaten = [
            'rechts' => [$x + $ab, $y - $schrift * 0.6, $x + $ab + $b, $y + $schrift * 0.6],
            'links'  => [$x - $ab - $b, $y - $schrift * 0.6, $x - $ab, $y + $schrift * 0.6],
        ];
        foreach ($kandidaten as $seite => $box) {
            if ($box[0] < $vx || $box[2] > $vx + $vw || $box[1] < $vy || $box[3] > $vy + $vh) {
                continue;
            }
            $frei = true;
            foreach ($punkte as $k2 => $p2) {
                if ($k2 !== $k && $zuNah($box, $p2['xy'])) {
                    $frei = false;
                    break;
                }
            }
            foreach ($frei ? $belegt : [] as $o) {
                if ($box[0] < $o[2] && $box[2] > $o[0] && $box[1] < $o[3] && $box[3] > $o[1]) {
                    $frei = false;
                    break;
                }
            }
            if ($frei) {
                $out[$k] = $seite;
                $belegt[] = $box;
                $boxen[] = $box;
                break;
            }
        }
    }
    return $out;
}

/**
 * Orte zur Orientierung (seit 10.11.2026, Wunsch Tobias): Staedte als kleiner grauer Punkt
 * mit Namen, unter den Regionen. Stufe 1 (grosse Staedte) immer, Stufe 2 (Alpenorte) nur bei
 * einem Ausschnitt bis KARTE_ORTE_STUFE2_GRAD Laengengrade. Koordinaten aus dem Gedaechtnis
 * (Ortsmitte, auf rund 1 km), nicht gegen eine Quelle geprueft; fuer die Orientierung reicht das.
 */
const KARTE_ORTE_STUFE2_GRAD = 10.0;
const KARTE_ORTE = [
    // Stufe 1
    ['München', 48.137, 11.575, 1], ['Innsbruck', 47.269, 11.404, 1], ['Salzburg', 47.800, 13.044, 1],
    ['Zürich', 47.377, 8.540, 1], ['Bozen', 46.498, 11.354, 1], ['Mailand', 45.464, 9.190, 1],
    ['Verona', 45.438, 10.992, 1], ['Venedig', 45.440, 12.316, 1], ['Wien', 48.208, 16.373, 1],
    ['Stuttgart', 48.776, 9.183, 1], ['Genf', 46.204, 6.143, 1], ['Lyon', 45.764, 4.835, 1],
    ['Turin', 45.070, 7.687, 1], ['Graz', 47.071, 15.439, 1], ['Ljubljana', 46.056, 14.506, 1],
    ['Bern', 46.948, 7.447, 1], ['Nürnberg', 49.452, 11.077, 1], ['Frankfurt', 50.110, 8.682, 1],
    ['Marseille', 43.296, 5.370, 1], ['Barcelona', 41.387, 2.168, 1], ['Paris', 48.857, 2.352, 1],
    ['Hamburg', 53.551, 9.994, 1], ['Berlin', 52.520, 13.405, 1], ['Rom', 41.903, 12.496, 1],
    ['Florenz', 43.770, 11.256, 1], ['Kopenhagen', 55.676, 12.568, 1], ['Madrid', 40.417, -3.704, 1],
    ['Lissabon', 38.722, -9.139, 1], ['Bordeaux', 44.838, -0.579, 1], ['Nantes', 47.218, -1.554, 1],
    // Stufe 2
    ['Garmisch', 47.492, 11.095, 2], ['Kufstein', 47.583, 12.170, 2], ['Landeck', 47.140, 10.567, 2],
    ['Bregenz', 47.503, 9.747, 2], ['Lienz', 46.829, 12.769, 2], ['Chur', 46.851, 9.532, 2],
    ['Brixen', 46.715, 11.657, 2], ['Meran', 46.671, 11.160, 2], ['Trient', 46.067, 11.121, 2],
    ['Villach', 46.611, 13.855, 2], ['Klagenfurt', 46.624, 14.308, 2], ['Kempten', 47.727, 10.315, 2],
    ['Rosenheim', 47.857, 12.123, 2], ['Zell am See', 47.324, 12.796, 2], ['Bludenz', 47.155, 9.822, 2],
    ['Reutte', 47.486, 10.719, 2], ['Kitzbühel', 47.446, 12.392, 2], ['St. Moritz', 46.498, 9.839, 2],
    ['Lugano', 46.004, 8.951, 2], ['Bergamo', 45.698, 9.677, 2], ['Udine', 46.063, 13.235, 2],
    ['Augsburg', 48.371, 10.898, 2], ['Bischofshofen', 47.418, 13.219, 2], ['Liezen', 47.567, 14.240, 2],
    ['Bad Tölz', 47.760, 11.557, 2], ['Belluno', 46.140, 12.217, 2], ['Davos', 46.802, 9.836, 2],
];

/**
 * Schnee-Modus (seit 10.11.2026, Auswahl Tobias): nur diese Orte, Stufe 0 = fest. Sie stehen
 * immer da (sofern im Ausschnitt), werden vor den Regionsnamen gesetzt und duerfen notfalls
 * unter einem Regionspunkt liegen. Livigno, Oberstdorf und St. Anton liegen an Regionspunkten;
 * deren Regionsname weicht dann dem Ortsnamen.
 */
const KARTE_ORTE_SCHNEE = [
    ['Salzburg', 47.800, 13.044, 0], ['Wien', 48.208, 16.373, 0], ['Innsbruck', 47.269, 11.404, 0],
    ['Bozen', 46.498, 11.354, 0], ['Livigno', 46.538, 10.136, 0], ['Oberstdorf', 47.409, 10.279, 0],
    ['St. Anton', 47.127, 10.268, 0], ['Bad Tölz', 47.760, 11.557, 0], ['Garmisch', 47.492, 11.095, 0],
];

/**
 * Schnee-Modus, zusaetzlich (seit 10.11.2026): fuellen die Luecken, aber nur wo Platz ist
 * (nach den Regionsnamen gesetzt, Stufe 2 wie im Wind-Modus). Koordinaten aus dem Gedaechtnis.
 */
const KARTE_ORTE_SCHNEE_LUECKEN = [
    ['Kufstein', 47.583, 12.170, 2], ['Kitzbühel', 47.446, 12.392, 2], ['Zell am See', 47.324, 12.796, 2],
    ['Lienz', 46.829, 12.769, 2], ['Villach', 46.611, 13.855, 2], ['Klagenfurt', 46.624, 14.308, 2],
    ['Schladming', 47.393, 13.687, 2], ['Bischofshofen', 47.418, 13.219, 2], ['Berchtesgaden', 47.631, 13.002, 2],
    ['Rosenheim', 47.857, 12.123, 2], ['Kempten', 47.727, 10.315, 2], ['Reutte', 47.486, 10.719, 2],
    ['Landeck', 47.140, 10.567, 2], ['Bregenz', 47.503, 9.747, 2], ['Bludenz', 47.155, 9.822, 2],
    ['Chur', 46.851, 9.532, 2], ['Davos', 46.802, 9.836, 2], ['St. Moritz', 46.498, 9.839, 2],
    ['Meran', 46.671, 11.160, 2], ['Brixen', 46.715, 11.657, 2], ['Sterzing', 46.893, 11.433, 2],
    ['Bruneck', 46.796, 11.938, 2], ['Cortina', 46.537, 12.136, 2], ['Trient', 46.067, 11.121, 2],
    ['Bormio', 46.467, 10.371, 2], ['Mayrhofen', 47.167, 11.865, 2], ['Sölden', 46.966, 11.007, 2],
    ['Lech', 47.208, 10.142, 2], ['Kaprun', 47.272, 12.760, 2], ['Gastein', 47.170, 13.103, 2],
    ['Graz', 47.071, 15.439, 1], ['Linz', 48.306, 14.286, 1], ['München', 48.137, 11.575, 1],
    ['Augsburg', 48.371, 10.898, 2], ['Zürich', 47.377, 8.540, 1], ['Verona', 45.438, 10.992, 1],
    ['Venedig', 45.440, 12.316, 1], ['Ljubljana', 46.056, 14.506, 1], ['Udine', 46.063, 13.235, 2],
];

/**
 * Welche Orte passen in den Ausschnitt, ohne Regionspunkte, deren Namen, den Standort oder
 * einander zu verdecken? Erst Stufe 1, dann Stufe 2; Name rechts, links, darueber oder darunter,
 * sonst kein Ort.
 * $frei: Liste von [x, y] (Punkte, Standort), $boxen: Namensflaechen aus karte_namen().
 * Stufe 0 (fest): Punkt immer, Name an der ersten freien Seite, sonst rechts (bzw. die erste
 * Seite im Ausschnitt), auch ueber einem Regionspunkt. $gesetzt bekommt die belegten Flaechen.
 * Rueckgabe Liste ['name', 'xy', 'seite', 'stufe'].
 */
function karte_orte(array $ausschnitt, float $rp, array $punkte, array $boxen, array $orte = KARTE_ORTE, ?array &$gesetzt = null, bool $festNotfall = true): array
{
    [$vx, $vy, $vw, $vh] = $ausschnitt;
    $schrift = $rp * 0.85;
    $belegt = $boxen;
    foreach ($punkte as [$x, $y]) {
        $belegt[] = [$x - $rp * 1.2, $y - $rp * 1.2, $x + $rp * 1.2, $y + $rp * 1.2];
    }
    $stufe2 = $vw <= KARTE_ORTE_STUFE2_GRAD * KARTE_K;
    usort($orte, fn($a, $b) => $a[3] <=> $b[3]);
    $out = [];
    foreach ($orte as [$name, $lat, $lon, $stufe]) {
        if ($stufe > 1 && !$stufe2) {
            continue;
        }
        [$x, $y] = karte_punkt($lat, $lon);
        $rd = $rp * 0.25;
        $dot = [$x - $rd, $y - $rd, $x + $rd, $y + $rd];
        if ($dot[0] < $vx || $dot[2] > $vx + $vw || $dot[1] < $vy || $dot[3] > $vy + $vh) {
            continue;
        }
        $b = mb_strlen($name) * 0.55 * $schrift;
        $kandidaten = [
            'rechts' => [$x + $rp * 0.5, $y - $schrift * 0.6, $x + $rp * 0.5 + $b, $y + $schrift * 0.6],
            'links'  => [$x - $rp * 0.5 - $b, $y - $schrift * 0.6, $x - $rp * 0.5, $y + $schrift * 0.6],
            'oben'   => [$x - $b / 2, $y - $rp * 0.4 - $schrift * 1.1, $x + $b / 2, $y - $rp * 0.4],
            'unten'  => [$x - $b / 2, $y + $rp * 0.4, $x + $b / 2, $y + $rp * 0.4 + $schrift * 1.1],
        ];
        $ueber = fn(array $a, array $o) => $a[0] < $o[2] && $a[2] > $o[0] && $a[1] < $o[3] && $a[3] > $o[1];
        $fest = $stufe === 0;
        if (!$fest && array_filter($belegt, fn($o) => $ueber($dot, $o))) {
            continue;
        }
        $notfall = null;
        $wahl = null;
        foreach ($kandidaten as $seite => $box) {
            if ($box[0] < $vx || $box[2] > $vx + $vw || $box[1] < $vy || $box[3] > $vy + $vh) {
                continue;
            }
            $notfall ??= [$seite, $box];
            if (array_filter($belegt, fn($o) => $ueber($box, $o))) {
                continue;
            }
            $wahl = [$seite, $box];
            break;
        }
        // $festNotfall false (seit 16.12.2026, Schnee-Karte bei Prioritaet Schneehoehe): auch ein fester
        // Ort faellt weg, wenn sein Name nirgends frei steht, statt ueber einem Kaestchen zu liegen
        $wahl ??= $fest && $festNotfall ? $notfall : null;
        if ($wahl) {
            $out[] = ['name' => $name, 'xy' => [$x, $y], 'seite' => $wahl[0], 'stufe' => $stufe];
            $belegt[] = $wahl[1];
            $belegt[] = $dot;
            $gesetzt[] = $wahl[1];
        }
    }
    return $out;
}

/** SVG der Orte (unter den Regionspunkten zeichnen, nicht anklickbar). */
function karte_orte_svg(array $orte, float $rp): string
{
    if (!$orte) {
        return '';
    }
    $s = '<g class="orte" aria-hidden="true">';
    foreach ($orte as $o) {
        [$x, $y] = $o['xy'];
        [$tx, $ty, $anker] = match ($o['seite']) {
            'rechts' => [$x + $rp * 0.5, $y + $rp * 0.3, ''],
            'links'  => [$x - $rp * 0.5, $y + $rp * 0.3, ' links'],
            'oben'   => [$x, $y - $rp * 0.65, ' mitte'],
            default  => [$x, $y + $rp * 0.4 + $rp * 0.85 * 0.85, ' mitte'],
        };
        $s .= '<circle cx="' . round($x, 2) . '" cy="' . round($y, 2) . '" r="' . round($rp * 0.22, 2) . '"/>'
            . '<text class="' . trim(($o['stufe'] <= 1 ? 'gross' : '') . $anker) . '" x="' . round($tx, 2)
            . '" y="' . round($ty, 2) . '" font-size="' . round($rp * 0.85, 2) . '" stroke-width="' . round($rp * 0.25, 2) . '">'
            . htmlspecialchars($o['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</text>';
    }
    return $s . '</g>';
}

/**
 * Wert eines Punkts: Chance am Tag $tag, oder ohne Tag die beste Chance der
 * angezeigten Tage (ohne Ensemble: 1 wenn das Modellmittel ein Fenster sieht).
 * Rueckgabe ['chance' => ?float, 'tag' => ?string, 'geht' => bool]
 */
function karte_wert(array $eintrag, ?string $tag): array
{
    $tage = $tag !== null ? [$tag => $eintrag['tage'][$tag] ?? null] : $eintrag['tage'];
    $best = ['chance' => null, 'tag' => null, 'geht' => false];
    foreach ($tage as $t => $d) {
        if ($d === null || !empty($d['vorbei']) || !empty($d['offen'])) {
            continue;
        }
        $c = $d['ens']['chance'] ?? null;
        $geht = (bool)$d['det']['geht'];
        $wert = $c ?? ($geht ? 1.0 : 0.0);
        $bisher = $best['chance'] ?? ($best['geht'] ? 1.0 : -1.0);
        if ($best['tag'] === null || $wert > $bisher) {
            $best = ['chance' => $c, 'tag' => $t, 'geht' => $geht];
        }
    }
    return $best;
}

// ===================================================================
// MAENNCHEN AM STANDORT (seit 8.11.2026, fuer beide Modi seit 9.11.2026)
// ===================================================================

/**
 * Standort als Maennchen mit allem, was die Animation braucht (Skript lib/maennchen.js):
 * Bus mit Fahrer und Spur, Puls am Ziel, Blicklinie, Ankunft am Ziel, Sprechblase.
 * Steht ueber den Punkten mit den Fuessen am Ort. Geometrie in Einheiten von 0,7 x $rp
 * (Kopf oben bei -3,65), die Gruppe skaliert. Ohne JavaScript steht es still da.
 * $ankunft: 'palme' (Meer im Sueden), 'sack' (Windsack), 'ski' (Schnee-Modus: Ski im
 * Schnee, Flocken; der Bus hat dann Ski auf dem Dach). Ohne Ziel nur das Maennchen.
 * $flugzeug (seit 9.11.2026, Flugziele im Wind-Modus): statt des Busses ein Flugzeug, das im
 * hohen Bogen hinfliegt; gleiche ids, damit das Skript es wie den Bus bewegt.
 * $zielText: steht nach der Ankunft unter dem Ziel und bleibt (Flug: CO2 hin und zurueck).
 * $nein (seit 13.11.2026, Schnee-Modus): ['xy' => [x, y], 'text' => 'Naa, Stufe 4!'] fuer die beste
 * Region, zu der das Maennchen nicht faehrt (Lawinenwarnstufe ab 4): es zeigt erst dorthin,
 * schuettelt den Kopf (Sprechblase mit dem Text, roter Puls am Punkt) und zeigt dann aufs Ziel,
 * oder zuckt ohne Ziel mit den Schultern.
 */
function maennchen_svg(array $heimXY, float $rp, ?array $ziel, string $ankunft, string $titel, bool $flugzeug = false, ?string $zielText = null, ?array $nein = null): string
{
    $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $u = $rp * 0.7;
    $hx = round($heimXY[0], 1);
    $hy = round($heimXY[1], 1);
    $arm = fn(string $id, float $x, float $grad) => '<rect class="arm" id="' . $id . '" x="-0.15" y="0" width="0.3" height="1.4" rx="0.15" transform="translate(' . $x . ' -2.2) rotate(' . $grad . ')"/>';
    $o = '';
    if ($nein) {
        $o .= '<circle class="puls nein" id="heimNeinPuls" cx="' . round($nein['xy'][0], 1) . '" cy="' . round($nein['xy'][1], 1) . '" r="' . round($rp, 2) . '" opacity="0"/>' . "\n";
        if (!$ziel) {
            $o .= '<path class="blick" id="heimBlick" d="" opacity="0"/>' . "\n";
        }
        $o .= maennchen_blase('heimNein', 'juchhu nein', $nein['text']) . "\n";
    }
    if ($ziel) {
        $zx = round($ziel[0], 1);
        $zy = round($ziel[1], 1);
        $o .= '<path class="busspur" id="heimSpur" d="" opacity="0"/>' . "\n"
            . '<circle class="puls" id="heimPuls" cx="' . $zx . '" cy="' . $zy . '" r="' . round($rp, 2) . '" opacity="0"/>' . "\n"
            . ($flugzeug
               // Seitenansicht, Nase nach rechts, Raeder auf y = 0 wie beim Bus
               ? '<g class="bus flugzeug" id="heimBus" data-art="flugzeug" opacity="0">'
                 . '<path class="leitwerk" d="M-2.55,-1.75L-3.05,-3.55H-2.35L-1.35,-1.75Z"/>'
                 . '<path class="wagen" d="M-3.05,-1.45Q-3.05,-2.05 -2.45,-2.05H1.9Q3.25,-2.05 3.4,-1.35Q3.25,-0.75 2.2,-0.75H-2.45Q-3.05,-0.75 -3.05,-1.45Z"/>'
                 . '<path class="fluegel" d="M-0.85,-1.3L0.65,-1.3L-0.55,0.15H-1.25Z"/>'
                 . '<path class="fenster" d="M2.35,-1.9Q3.05,-1.85 3.15,-1.45H2.35Z"/>'
                 . '<circle class="fenster" cx="-1.7" cy="-1.55" r="0.17"/><circle class="fenster" cx="-1.05" cy="-1.55" r="0.17"/><circle class="fenster" cx="0.95" cy="-1.55" r="0.17"/><circle class="fenster" cx="1.6" cy="-1.55" r="0.17"/>'
                 . '<line class="fahrwerk" x1="1.7" y1="-0.75" x2="1.7" y2="-0.3"/><line class="fahrwerk" x1="-0.9" y1="-0.75" x2="-0.9" y2="-0.3"/>'
                 . '<circle class="rad" cx="1.7" cy="-0.22" r="0.22"/><circle class="rad" cx="-0.9" cy="-0.22" r="0.22"/>'
                 . '<circle class="fahrer" id="heimFahrer" cx="2.55" cy="-1.55" r="0.25" opacity="0"/></g>' . "\n"
               : '<g class="bus" id="heimBus" opacity="0">'
            . ($ankunft === 'ski' ? '<rect class="skier" x="-2.6" y="-4.32" width="3.9" height="0.26" rx="0.13"/>' : '')
            . '<rect class="dach" x="-2.2" y="-4" width="3.2" height="0.6" rx="0.25"/>'
            . '<path class="wagen" d="M-2.8,-0.8V-2.9Q-2.8,-3.3 -2.4,-3.3H1.5L2.8,-1.9V-0.8Z"/>'
            . '<path class="fenster" d="M1.65,-3.05L2.5,-2H1.65Z"/>'
            . '<rect class="fenster" x="-2.35" y="-2.95" width="1.2" height="0.8" rx="0.2"/>'
            . '<rect class="fenster" x="-0.85" y="-2.95" width="1.4" height="0.8" rx="0.2"/>'
            . '<circle class="rad" cx="-1.6" cy="-0.7" r="0.62"/><circle class="nabe" cx="-1.6" cy="-0.7" r="0.22"/>'
            . '<circle class="rad" cx="1.6" cy="-0.7" r="0.62"/><circle class="nabe" cx="1.6" cy="-0.7" r="0.22"/>'
            . '<circle class="fahrer" id="heimFahrer" cx="0" cy="-2.5" r="0.3" opacity="0"/></g>' . "\n")
            . '<path class="blick" id="heimBlick" d="" opacity="0"/>' . "\n";
        if ($ankunft === 'palme') {
            $o .= '<g class="ankunft palme" id="heimAnkunft" data-art="palme" opacity="0"><path class="stamm" d="M0,0Q0.4,-2 0.15,-4"/><g id="heimWedel">';
            foreach ([-165, -125, -80, -40, -5] as $w) {
                $o .= '<path class="wedel" data-w="' . $w . '" d="M0,0Q1.1,-0.7 2.3,0.4"/>';
            }
            $o .= '</g></g>';
        } elseif ($ankunft === 'ski') {
            // Zwei Ski ueber Kreuz im Schneehaufen, ringsum fallen Flocken (Skript)
            $o .= '<g class="ankunft ski" id="heimAnkunft" data-art="ski" opacity="0"><g id="heimSki">'
                . '<rect class="brett" x="-0.28" y="-4.4" width="0.56" height="4.4" rx="0.28" transform="translate(-0.75 0) rotate(15)"/>'
                . '<rect class="brett" x="-0.28" y="-4.4" width="0.56" height="4.4" rx="0.28" transform="translate(0.75 0) rotate(-15)"/></g>'
                . '<path class="hang" d="M-2.3,0.15Q-1.2,-1.2 0,-1.05Q1.2,-1.2 2.3,0.15Z"/><g id="heimFlocken">';
            for ($i = 0; $i < 7; $i++) {
                $o .= '<circle class="flocke" r="0.32" opacity="0"/>';
            }
            $o .= '</g></g>';
        } else {
            $o .= '<g class="ankunft windsack" id="heimAnkunft" data-art="sack" opacity="0"><line class="mast" x1="0" y1="0" x2="0" y2="-4.2"/><g id="heimSack">';
            for ($i = 0; $i < 4; $i++) {
                $o .= '<polygon class="' . ($i % 2 ? 'hell' : 'rot') . '" points="0,0"/>';
            }
            $o .= '</g></g>';
        }
        if ($zielText !== null) {
            $o .= "\n" . '<text class="zieltext" id="heimZieltext" x="' . $zx . '" y="' . round($zy + $rp * 2.7, 2) . '" font-size="' . round($rp * 1.05, 2)
                . '" stroke-width="' . round($rp * 0.35, 2) . '" opacity="0">' . $h($zielText) . '</text>';
        }
        $o .= "\n" . maennchen_blase('heimJuchhu', 'juchhu', 'Juchhu!', 5.4) . "\n";
    }
    $o .= '<g class="heim" id="heim" transform="translate(' . $hx . ' ' . $hy . ') scale(' . round($u, 3) . ')"'
        . "\n" . '   data-x="' . $hx . '" data-y="' . $hy . '" data-u="' . round($u, 3) . '" data-rp="' . round($rp, 3) . '"'
        . ($nein ? ' data-nein="' . round($nein['xy'][0], 1) . ',' . round($nein['xy'][1], 1) . '"' : '')
        . ($ziel ? ' data-wohin="' . round($ziel[0], 1) . ',' . round($ziel[1], 1) . '"' : '') . ">\n"
        . '  <title>' . $h($titel) . ($ziel || $nein ? ' · antippen: wohin fahr ma?' : '') . "</title>\n"
        . '  ' . $arm('heimArmL', -0.62, 12) . "\n"
        . '  ' . $arm('heimArmR', 0.62, -12) . "\n"
        . '  <rect class="arm" id="heimOber" x="-0.15" y="0" width="0.3" height="0.55" rx="0.15" opacity="0"/>' . "\n"
        . '  <rect class="arm" id="heimUnter" x="-0.15" y="0" width="0.3" height="0.85" rx="0.15" opacity="0"/>' . "\n"
        . '  <rect class="arm" id="heimZeig" x="-0.15" y="0" width="0.3" height="1.4" rx="0.15" opacity="0"/>' . "\n"
        . '  <path d="M-0.75,-2.35H0.75V-1.1H0.55V0H0.13V-1H-0.13V0H-0.55V-1.1H-0.75Z"/>' . "\n"
        . '  <circle id="heimKopf" cx="0" cy="-3.25" r="0.4"/>' . "\n"
        . '</g>';
    return $o;
}

/**
 * Sprechblase ueber dem Kopf des Maennchens, Zipfel bei (0, 0), in Einheiten des Maennchens.
 * $breite: ohne Angabe nach der Textlaenge geschaetzt. Steht sie seitlich (kein Platz oben),
 * baut das Skript den Pfad aus data-b neu.
 */
function maennchen_blase(string $id, string $klasse, string $text, ?float $breite = null): string
{
    $b = $breite ?? round(mb_strlen($text) * 0.62 + 0.9, 1);
    $r = round($b - 0.8, 2);
    $r4 = round($r - 0.4, 2);
    return '<g class="' . $klasse . '" id="' . $id . '" data-b="' . $b . '" opacity="0"><path d="M0,0L0.9,-1H' . $r4 . 'Q' . $r . ',-1 ' . $r . ',-1.4V-2.6Q' . $r . ',-3 ' . $r4
        . ',-3H-0.4Q-0.8,-3 -0.8,-2.6V-1.4Q-0.8,-1 -0.4,-1H0.25Z"/><text x="' . round(($r - 0.8) / 2, 2) . '" y="-1.58" font-size="1.2">'
        . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</text></g>';
}

/** Schalter "Ton beim Antippen des Maennchens" fuer den Fuss (das Skript zeigt ihn, wenn es ein Ziel gibt) */
function maennchen_ton_schalter(): string
{
    return '<div class="design" id="ton" role="group" aria-label="Ton" hidden><span>Ton beim Antippen des Männchens</span><button type="button" data-ton="an" aria-pressed="false">An</button><button type="button" data-ton="aus" aria-pressed="false">Aus</button></div>';
}

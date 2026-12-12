<?php
/**
 * Skitouren in der Gegend (seit 12.12.2026, Wunsch Tobias): Links auf Tourenportale je
 * Schnee-Region. Nur Links, keine fremden Inhalte auf der Seite, nichts wird abgerufen.
 *
 * Katalog (daten/schneeregionen.json):
 *   tourenportale  {id: {name, url, hinweis?}}         Portale, Anzeige und Quellenangabe
 *   regionen[].touren [{portal, url, titel}]           von Hand gewaehlte Regionsseiten,
 *                                                      geprueft mit tools/touren_pruefen.php
 *   regionen[].c2c_gebiet {a, name}                    Gebirgsgruppe auf camptocamp.org (area_type
 *                                                      range); der Link zeigt deren Skitouren
 * camptocamp: Zuerst war ein Rechteck um den Vorhersagepunkt geplant (bbox in Web-Mercator-
 * Metern). Die Website verwirft es aber auf dem Handy (Karte nicht sichtbar) und zeigt alle
 * Routen weltweit (Foto der Action am 12.12.2026). Der Filter nach Gebiet (a=) haelt. Das
 * Rechteck nutzt nur noch tools/touren_pruefen.php: es fragt die API nach den Routen um den
 * Punkt und zaehlt deren Gebirgsgruppen; die haeufigste steht im Katalog.
 *
 * Grundsatz Lawine: Die Links sagen nichts darueber, ob eine Tour bei der Lage geht.
 */

const TOUREN_C2C_KM = 12;   // halbe Kantenlaenge des Rechtecks um den Vorhersagepunkt
const TOUREN_C2C_PORTAL = 'camptocamp';
const TOUREN_HINWEIS = 'Tourenbeschreibungen fremder Seiten. Ob eine Tour bei der aktuellen Lawinenlage und den Verhältnissen geht, beurteilt man selbst.';

/** Web-Mercator (EPSG:3857) in Metern fuer [Breite, Laenge] */
function touren_mercator(float $lat, float $lon): array
{
    $r = 6378137.0;
    return [$r * deg2rad($lon), $r * log(tan(M_PI / 4 + deg2rad($lat) / 2))];
}

/** Rechteck um den Punkt in Web-Mercator: [xmin, ymin, xmax, ymax], ganze Meter */
function touren_c2c_bbox(array $punkt, float $km = TOUREN_C2C_KM): array
{
    [$lat, $lon] = [(float)$punkt[0], (float)$punkt[1]];
    $dLat = $km / 111.32;
    $dLon = $km / (111.32 * cos(deg2rad($lat)));
    [$x1, $y1] = touren_mercator($lat - $dLat, $lon - $dLon);
    [$x2, $y2] = touren_mercator($lat + $dLat, $lon + $dLon);
    return array_map(fn($v) => (int)round($v), [$x1, $y1, $x2, $y2]);
}

/** camptocamp-API: Routen Skitour um den Vorhersagepunkt (nur fuer tools/touren_pruefen.php) */
function touren_c2c_url(array $region, string $basis = 'https://www.camptocamp.org/routes'): string
{
    return $basis . '?bbox=' . implode(',', touren_c2c_bbox($region['punkt'])) . '&act=skitouring';
}

/** camptocamp-Website: Skitouren einer Gebirgsgruppe */
function touren_c2c_gebiet_url(int $a): string
{
    return 'https://www.camptocamp.org/routes?a=' . $a . '&act=skitouring';
}

/**
 * Links einer Region: [[portal, titel, url], ...], erst die von Hand gewaehlten (Reihenfolge
 * wie im Katalog), dann die Gebirgsgruppe auf camptocamp, sofern das Portal im Katalog steht.
 */
function touren_links(array $region, array $portale): array
{
    $l = [];
    foreach ($region['touren'] ?? [] as $t) {
        if (isset($portale[$t['portal'] ?? ''])) {
            $l[] = [$t['portal'], (string)$t['titel'], (string)$t['url']];
        }
    }
    if (isset($portale[TOUREN_C2C_PORTAL]) && ($g = $region['c2c_gebiet'] ?? null)) {
        $l[] = [TOUREN_C2C_PORTAL, (string)$g['name'], touren_c2c_gebiet_url((int)$g['a'])];
    }
    return $l;
}

/** Knopf fuer die Regionskachel (in der Zeile mit dem Maps-Knopf), springt zur Detailseite */
function touren_knopf_html(array $region, array $portale): string
{
    if (!touren_links($region, $portale)) {
        return '';
    }
    $e = fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $ski = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M4 20 20 4M8 21 21 8M3 15l3 3M10 22l2-2"/></svg>';
    return '<a class="maps-knopf" href="' . $e('schnee_stunden.php?' . http_build_query(['region' => $region['id']]) . '#touren')
        . '" title="Skitouren in der Gegend auf Tourenportalen">' . $ski . 'Skitouren</a>';
}

/** Abschnitt fuer die Detailseite (HTML), leer ohne Links */
function touren_html(array $region, array $portale): string
{
    $links = touren_links($region, $portale);
    if (!$links) {
        return '';
    }
    $e = fn(string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $nachPortal = [];
    foreach ($links as [$p, $titel, $url]) {
        $nachPortal[$p][] = [$titel, $url];
    }
    $o = '<ul class="touren klein">';
    foreach ($nachPortal as $p => $ls) {
        $po = $portale[$p];
        $o .= '<li><b>' . $e($po['name']) . '</b>' . (!empty($po['hinweis']) ? ' <span class="leise">' . $e($po['hinweis']) . '</span>' : '') . '<br>';
        foreach ($ls as $i => [$titel, $url]) {
            $o .= ($i ? ' · ' : '') . '<a href="' . $e($url) . '" rel="noopener">' . $e($titel) . ' ↗</a>';
        }
        $o .= '</li>';
    }
    return $o . '</ul><p class="klein leise">' . $e(TOUREN_HINWEIS) . '</p>';
}

/** Fehler in tourenportale und regionen[].touren */
function touren_pruefen(array $d): array
{
    $f = [];
    $portale = $d['tourenportale'] ?? [];
    if (!is_array($portale)) {
        return ['tourenportale muss ein Objekt sein'];
    }
    foreach ($portale as $id => $p) {
        if (!preg_match('/^[a-z0-9-]+$/', (string)$id)) {
            $f[] = "tourenportale.$id: id nur a-z, 0-9, -";
        }
        if (!is_string($p['name'] ?? null) || $p['name'] === '') {
            $f[] = "tourenportale.$id: name fehlt";
        }
        if (!is_string($p['url'] ?? null) || !str_starts_with($p['url'], 'https://')) {
            $f[] = "tourenportale.$id: url muss mit https:// beginnen";
        }
    }
    foreach ($d['regionen'] ?? [] as $r) {
        $wo = 'Schneeregion ' . ($r['id'] ?? '?');
        if (isset($r['c2c_gebiet']) && (!is_int($r['c2c_gebiet']['a'] ?? null) || $r['c2c_gebiet']['a'] < 1
                                        || !is_string($r['c2c_gebiet']['name'] ?? null) || $r['c2c_gebiet']['name'] === '')) {
            $f[] = "$wo: c2c_gebiet braucht a (Zahl) und name";
        }
        $urls = [];
        foreach ($r['touren'] ?? [] as $t) {
            if (!isset($portale[$t['portal'] ?? ''])) {
                $f[] = "$wo: touren-Portal " . ($t['portal'] ?? '?') . ' steht nicht in tourenportale';
                continue;
            }
            if (!is_string($t['titel'] ?? null) || $t['titel'] === '') {
                $f[] = "$wo: touren brauchen titel";
            }
            $url = $t['url'] ?? null;
            $basis = parse_url((string)$portale[$t['portal']]['url'], PHP_URL_HOST);
            if (!is_string($url) || !str_starts_with($url, 'https://') || parse_url($url, PHP_URL_HOST) !== $basis) {
                $f[] = "$wo: touren-url muss https sein und zu {$t['portal']} ($basis) gehören";
            } elseif (isset($urls[$url])) {
                $f[] = "$wo: touren-url doppelt";
            }
            $urls[(string)$url] = true;
        }
    }
    return $f;
}

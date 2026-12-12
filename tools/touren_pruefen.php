<?php
/**
 * Skitouren-Links pruefen (seit 12.12.2026, Action "Touren-Links prüfen").
 *
 *   php tools/touren_pruefen.php daten/schneeregionen.json
 *
 * 1. Jede von Hand eingetragene Regionsseite (regionen[].touren) abrufen: HTTP-Status,
 *    Ziel nach Weiterleitung, <title>, grob die Zahl der Touren auf der Seite.
 * 2. Je Region bei der camptocamp-API zaehlen, wie viele Skitouren-Routen im Rechteck liegen
 *    (gleiches Rechteck wie der Link auf der Seite, touren_c2c_bbox()).
 * Exit 1, wenn eine Seite nicht mit 200 antwortet. Aendert nichts.
 */

require __DIR__ . '/../server/web/lib/regionen.php';
require __DIR__ . '/../server/web/lib/bewertung.php';
require __DIR__ . '/../server/web/lib/schnee.php';

$datei = $argv[1] ?? 'daten/schneeregionen.json';
$k = schnee_katalog_laden($datei);

function holen_url(string $url): array
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'Wohinfahrma Linkpruefung (wohinfahrma.de)', CURLOPT_ENCODING => '']);
    $body = curl_exec($c);
    $info = curl_getinfo($c);
    curl_close($c);
    return [(int)$info['http_code'], (string)$info['url'], is_string($body) ? $body : ''];
}

function touren_zahl(string $portal, string $html): string
{
    if ($portal === 'bergtour-online' && preg_match('/Die (\d+) sch(?:ö|&ouml;)nsten/u', $html, $m)) {
        return $m[1] . ' (laut Seite)';
    }
    if ($portal === 'almenrausch') {
        $n = preg_match_all('/Skitour \| /u', $html);
        $seiten = preg_match_all('#href="[^"]*/(\d+)/"#', $html, $mm) ? max(array_map('intval', $mm[1])) : 0;
        return $n . ' Einträge auf Seite 1' . ($seiten > 1 ? ", Seiten bis $seiten" : '');
    }
    return '?';
}

$fehler = 0;
echo "== Regionsseiten\n";
$gesehen = [];
foreach ($k['regionen'] as $r) {
    foreach ($r['touren'] ?? [] as $t) {
        $url = $t['url'];
        if (!isset($gesehen[$url])) {
            [$code, $ziel, $html] = holen_url($url);
            $titel = preg_match('#<title[^>]*>(.*?)</title>#si', $html, $m) ? trim(html_entity_decode(strip_tags($m[1]))) : '';
            $gesehen[$url] = [$code, $ziel, $titel, touren_zahl($t['portal'], $html)];
            usleep(500000);   // hoeflich: eine halbe Sekunde zwischen den Abrufen
        }
        [$code, $ziel, $titel, $zahl] = $gesehen[$url];
        $ok = $code === 200 && rtrim($ziel, '/') === rtrim($url, '/');
        $fehler += $ok ? 0 : 1;
        printf("%s %-22s %-14s %s | %s | Touren %s%s\n", $ok ? 'ok    ' : 'FEHLER', $r['id'], $t['portal'], $code, mb_substr($titel, 0, 90), $zahl,
               rtrim($ziel, '/') === rtrim($url, '/') ? '' : " | weitergeleitet nach $ziel");
    }
}

echo "\n== camptocamp, Skitouren-Routen im Rechteck (" . TOUREN_C2C_KM . " km um den Punkt) und ihre Gebirgsgruppen\n";
$gebiete = [];
foreach ($k['regionen'] as $r) {
    $api = touren_c2c_url($r, 'https://api.camptocamp.org/routes') . '&limit=100&pl=de';
    [$code, , $body] = holen_url($api);
    $j = json_decode($body, true);
    $zaehl = [];
    foreach ($j['documents'] ?? [] as $doc) {
        foreach ($doc['areas'] ?? [] as $a) {
            if (($a['area_type'] ?? '') === 'range') {
                $id = (int)$a['document_id'];
                $name = '';
                foreach ($a['locales'] ?? [] as $l) {
                    if ($name === '' || ($l['lang'] ?? '') === 'de') {
                        $name = (string)($l['title'] ?? '');
                    }
                }
                $zaehl[$id] ??= ['id' => $id, 'name' => $name, 'n' => 0];
                $zaehl[$id]['n']++;
            }
        }
    }
    usort($zaehl, fn($a, $b) => $b['n'] <=> $a['n']);
    $gebiete[$r['id']] = array_slice($zaehl, 0, 3);
    printf("%-22s %s %s Routen | %s\n", $r['id'], $code, $j['total'] ?? '?',
           implode(', ', array_map(fn($g) => "{$g['name']} (a={$g['id']}, {$g['n']})", $gebiete[$r['id']])));
    usleep(300000);
}
@file_put_contents(dirname($datei) . '/touren_pruefung/c2c_gebiete.json', json_encode($gebiete, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
echo "\n== Gebirgsgruppen im Katalog (c2c_gebiet), Skitouren-Routen je Gruppe\n";
$summen = [];
foreach ($k['regionen'] as $r) {
    $g = $r['c2c_gebiet'] ?? null;
    if (!$g) {
        echo "FEHLER {$r['id']}: kein c2c_gebiet\n";
        $fehler++;
        continue;
    }
    if (!isset($summen[$g['a']])) {
        [$code, , $body] = holen_url('https://api.camptocamp.org/routes?a=' . $g['a'] . '&act=skitouring&limit=1');
        $summen[$g['a']] = json_decode($body, true)['total'] ?? "? (HTTP $code)";
        usleep(300000);
    }
    $top = $gebiete[$r['id']][0]['id'] ?? null;
    printf("%-22s a=%d %s: %s Routen%s\n", $r['id'], $g['a'], $g['name'], $summen[$g['a']],
           $top !== null && $top !== $g['a'] ? " (häufigste um den Punkt: a=$top)" : '');
}
$st = $gebiete['stubai'][0]['id'] ?? null;
echo "\nGebiet Stubai: " . ($st ?? '') . "\n";
exit($fehler ? 1 : 0);

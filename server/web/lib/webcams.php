<?php
/**
 * Webcams im Wind-Modus (seit 20.12.2026): aufklappbare Liste aus $region['webcams'].
 * Nur Links auf die Seite des Anbieters, kein Bild, nichts wird abgerufen (wie im
 * Schnee-Modus). Ausgewaehlt von Hand: nur Webcams, die laut Anbieter aufs Wasser
 * schauen; wo sie stehen und wohin sie blicken, steht in blick. Katalog daten/regionen.json.
 */

/** Spot-Name zur Spot-id, sonst null */
function webcam_spot_name(array $region, ?string $spot): ?string
{
    foreach ($region['spots'] ?? [] as $s) {
        if ($spot !== null && ($s['id'] ?? null) === $spot) {
            return $s['name'];
        }
    }
    return null;
}

/** Webcams als aufklappbarer Block fuer Kachel und Stundenseite, leer ohne Webcam */
function wind_webcams_html(array $region, bool $offen = false): string
{
    $cams = $region['webcams'] ?? [];
    if (!$cams) {
        return '';
    }
    $e = fn(?string $s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    // Grosse Zeilen wie im Schnee-Modus (seit 20.12.2026): Die kleinen Textlinks trafen am Handy
    // oft daneben, der Tipp landete dann in der Kachel und tat nichts.
    $o = '<details class="spotinfo webcams-wind klein"' . ($offen ? ' open' : '') . '><summary>Webcams (' . count($cams) . ')</summary><div class="link-liste">';
    foreach ($cams as $c) {
        $spot = webcam_spot_name($region, $c['spot'] ?? null);
        $o .= '<a class="link-zeile" href="' . $e($c['url']) . '" rel="noopener"><span>' . $e($c['name'])
            . ($spot !== null && count($region['spots'] ?? []) > 1 ? ' <span class="marker">' . $e($spot) . '</span>' : '')
            . (!empty($c['blick']) ? '<span class="leise klein">' . $e($c['blick']) . '</span>' : '') . '</span>↗</a>';
    }
    return $o . '</div><p class="leise">Nur verlinkt, Bilder und Rechte beim Anbieter. Blickrichtung laut Anbieter, nicht laufend geprüft.</p></details>';
}

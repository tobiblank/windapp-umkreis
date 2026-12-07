<?php
// Probe einer zoombaren Karte (seit 7.12.2026, Wunsch Tobias; siehe SCHNEE.md, "Zoombare Karte").
// MapLibre GL JS mit eigenen PMTiles auf dem Webspace, keine fremden Server:
//   karte-probe/daten/basis.pmtiles     Grundkarte (Protomaps, OpenStreetMap), Ausschnitt bis z14
//   karte-probe/daten/gelaende.pmtiles  Hoehen (Mapterhorn, Terrarium) fuer Hangschatten und Hoehenlinien
//   karte-probe/fonts, karte-probe/sprites  Schriften und Symbole der Grundkarte
// Die Daten legt die Action "Karte Probe" ab (nicht im Repo), die Bibliotheken liegen in karte-probe/lib.
// Nur der Probe-Ausschnitt hat Daten. Nicht verlinkt, noindex.

const PROBE_BBOX = [10.6, 47.0, 12.0, 47.75];   // wie PROBE in .github/workflows/karte-probe.yml

$regionen = [];
foreach ([__DIR__ . '/lib/schneeregionen.json', __DIR__ . '/../../daten/schneeregionen.json'] as $datei) {
    $k = json_decode((string)@file_get_contents($datei), true);
    if (is_array($k['regionen'] ?? null)) {
        foreach ($k['regionen'] as $r) {
            $regionen[] = ['type' => 'Feature',
                           'geometry' => ['type' => 'Point', 'coordinates' => [$r['punkt'][1], $r['punkt'][0]]],
                           'properties' => ['id' => $r['id'], 'name' => $r['name'], 'hoehe' => $r['hoehe_tour'] ?? null]];
        }
        break;
    }
}
$v = fn(string $f): string => $f . '?v=' . @filemtime(__DIR__ . '/' . $f);
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Karte (Probe) – Wohinfahrma</title>
<link rel="stylesheet" href="<?= $v('karte-probe/lib/maplibre-gl.css') ?>">
<style>
  html, body { margin: 0; height: 100%; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
  #kopf { position: absolute; z-index: 2; top: 8px; left: 8px; right: 54px; background: rgba(255,255,255,.92);
          border-radius: 8px; padding: 6px 10px; font-size: 14px; box-shadow: 0 1px 4px rgba(0,0,0,.2); }
  #kopf a { color: #0a6c8c; }
  #kopf .klein { font-size: 12px; color: #555; }
  #karte { position: absolute; inset: 0; }
  #wahl { position: absolute; z-index: 2; bottom: 30px; left: 8px; background: rgba(255,255,255,.92); border-radius: 8px;
          padding: 6px 10px; font-size: 13px; box-shadow: 0 1px 4px rgba(0,0,0,.2); }
  #wahl label { display: block; margin: 2px 0; }
</style>
</head>
<body>
<div id="kopf"><b>Zoombare Karte – Probe</b> · <a href="schnee.php">zurück</a><br>
  <span class="klein">Nur Werdenfels, Karwendel, Innsbruck. Grundkarte OpenStreetMap, Gelände Mapterhorn, alles vom eigenen Server.</span></div>
<div id="karte"></div>
<div id="wahl">
  <label><input type="checkbox" id="w-schatten" checked> Hangschatten</label>
  <label><input type="checkbox" id="w-linien" checked> Höhenlinien</label>
  <label><input type="checkbox" id="w-3d"> 3D</label>
</div>
<script src="<?= $v('karte-probe/lib/maplibre-gl.js') ?>"></script>
<script src="<?= $v('karte-probe/lib/pmtiles.js') ?>"></script>
<script src="<?= $v('karte-probe/lib/basemaps.js') ?>"></script>
<script src="<?= $v('karte-probe/lib/mlcontour.min.js') ?>"></script>
<script>
(function () {
  var basis = location.origin + location.pathname.replace(/[^/]*$/, '') + 'karte-probe/';
  var bbox = <?= json_encode(PROBE_BBOX) ?>;
  var regionen = <?= json_encode(['type' => 'FeatureCollection', 'features' => $regionen], JSON_UNESCAPED_UNICODE) ?>;

  var protokoll = new pmtiles.Protocol();
  maplibregl.addProtocol('pmtiles', protokoll.tile);
  var gelaende = new pmtiles.PMTiles(basis + 'daten/gelaende.pmtiles');
  protokoll.add(gelaende);

  // Hoehenlinien: maplibre-contour holt die Hoehenkacheln selbst; hier aus derselben PMTiles-Datei
  var dem = new mlcontour.DemSource({ url: 'pmtiles-dem/{z}/{x}/{y}', encoding: 'terrarium', maxzoom: 12, worker: false });
  dem.manager.getTile = function (url) {
    var t = url.split('/').slice(-3).map(Number);
    return gelaende.getZxy(t[0], t[1], t[2]).then(function (r) {
      if (!r) { throw new Error('keine Kachel ' + url); }
      return { data: new Blob([r.data], { type: 'image/webp' }) };
    });
  };
  dem.setupMaplibre(maplibregl);

  var schichten = basemaps.layers('protomaps', basemaps.namedFlavor('light'), { lang: 'de' });
  var vor = function (id) { var i = schichten.findIndex(function (l) { return l.id === id; }); return i < 0 ? schichten.length : i; };
  schichten.splice(vor('water'), 0, {
    id: 'hangschatten', type: 'hillshade', source: 'gelaende',
    paint: { 'hillshade-exaggeration': 0.45, 'hillshade-shadow-color': '#4a5560', 'hillshade-highlight-color': '#ffffff' }
  });
  schichten.splice(vor('roads_tunnels_other_casing'), 0,
    { id: 'hoehenlinien', type: 'line', source: 'linien', 'source-layer': 'contours',
      paint: { 'line-color': 'rgba(150,100,50,.45)', 'line-width': ['match', ['get', 'level'], 1, 1, 0.5] } });
  schichten.splice(vor('places_subplace'), 0,
    { id: 'hoehenlinien-text', type: 'symbol', source: 'linien', 'source-layer': 'contours', filter: ['>', ['get', 'level'], 0],
      layout: { 'symbol-placement': 'line', 'text-size': 10, 'text-field': ['concat', ['number-format', ['get', 'ele'], {}], ' m'],
                'text-font': ['Noto Sans Regular'] },
      paint: { 'text-color': 'rgba(130,85,40,.9)', 'text-halo-color': 'rgba(255,255,255,.8)', 'text-halo-width': 1 } });
  schichten.push(
    { id: 'regionen', type: 'circle', source: 'regionen',
      paint: { 'circle-radius': 7, 'circle-color': '#1f6fd1', 'circle-stroke-color': '#fff', 'circle-stroke-width': 2 } },
    { id: 'regionen-text', type: 'symbol', source: 'regionen',
      layout: { 'text-field': ['get', 'name'], 'text-font': ['Noto Sans Medium'], 'text-size': 13, 'text-offset': [0, 1.2], 'text-anchor': 'top' },
      paint: { 'text-color': '#123', 'text-halo-color': '#fff', 'text-halo-width': 1.5 } });

  var rand = 0.3;
  var karte = new maplibregl.Map({
    container: 'karte',
    bounds: [[bbox[0], bbox[1]], [bbox[2], bbox[3]]],
    maxBounds: [[bbox[0] - rand, bbox[1] - rand], [bbox[2] + rand, bbox[3] + rand]],
    maxZoom: 16,
    hash: true,
    style: {
      version: 8,
      glyphs: basis + 'fonts/{fontstack}/{range}.pbf',
      sprite: basis + 'sprites/light',
      sources: {
        protomaps: { type: 'vector', url: 'pmtiles://' + basis + 'daten/basis.pmtiles',
                     attribution: '<a href="https://www.openstreetmap.org/copyright">© OpenStreetMap</a> · <a href="https://protomaps.com">Protomaps</a>' },
        gelaende: { type: 'raster-dem', url: 'pmtiles://' + basis + 'daten/gelaende.pmtiles', encoding: 'terrarium', tileSize: 512,
                    attribution: '<a href="https://mapterhorn.com/attribution">© Mapterhorn</a>' },
        linien: { type: 'vector', maxzoom: 15,
                  tiles: [dem.contourProtocolUrl({ multiplier: 1, thresholds: { 11: [100, 500], 12: [50, 250], 13: [20, 100], 14: [20, 100], 15: [10, 50] },
                                                   elevationKey: 'ele', levelKey: 'level', contourLayer: 'contours' })] },
        regionen: { type: 'geojson', data: regionen }
      },
      layers: schichten
    }
  });
  window.__karte = karte;   // fuer die Action "Karte Foto"
  karte.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
  karte.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-right');
  karte.addControl(new maplibregl.GeolocateControl({}), 'top-right');

  karte.on('click', 'regionen', function (e) {
    location.href = 'schnee_stunden.php?region=' + encodeURIComponent(e.features[0].properties.id);
  });
  karte.on('mouseenter', 'regionen', function () { karte.getCanvas().style.cursor = 'pointer'; });
  karte.on('mouseleave', 'regionen', function () { karte.getCanvas().style.cursor = ''; });

  var sicht = function (id, an) { if (karte.getLayer(id)) { karte.setLayoutProperty(id, 'visibility', an ? 'visible' : 'none'); } };
  document.getElementById('w-schatten').onchange = function () { sicht('hangschatten', this.checked); };
  document.getElementById('w-linien').onchange = function () { sicht('hoehenlinien', this.checked); sicht('hoehenlinien-text', this.checked); };
  document.getElementById('w-3d').onchange = function () {
    if (this.checked) { karte.setTerrain({ source: 'gelaende', exaggeration: 1.3 }); karte.easeTo({ pitch: 60 }); }
    else { karte.setTerrain(null); karte.easeTo({ pitch: 0 }); }
  };
})();
</script>
</body>
</html>

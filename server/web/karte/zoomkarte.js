// Wohinfahrma – zoombare Karte im Schnee-Modus (seit 7.12.2026, Wunsch Tobias; SCHNEE.md, "Zoombare Karte").
// Laedt MapLibre und die Kartendaten erst, wenn man "Große Karte" antippt; alles vom eigenen Server:
//   karte/daten/basis.pmtiles     Grundkarte (Protomaps, OpenStreetMap)
//   karte/daten/gelaende.pmtiles  Hoehen (Mapterhorn) fuer Hangschatten, Hoehenlinien, 3D
//   karte/fonts, karte/sprites    Schriften und Symbole der Grundkarte
// Die Werte (Regionen, Neuschnee- und Schneehoehen-Raster) stehen als JSON in der Seite
// (<script id="zoomkarte-daten">), dieselben wie auf der kleinen Karte.
(function () {
  'use strict';
  var knopf = document.getElementById('zoomkarteKnopf');
  var datenEl = document.getElementById('zoomkarte-daten');
  if (!knopf || !datenEl) { return; }
  var D = JSON.parse(datenEl.textContent);
  var basis = new URL('karte/', location.href).href;
  var huelle = null, karte = null, geladen = null;

  function skript(src) {
    return new Promise(function (ok, fehler) {
      var s = document.createElement('script');
      s.src = basis + src; s.onload = ok; s.onerror = function () { fehler(new Error(src)); };
      document.head.appendChild(s);
    });
  }
  function bibliotheken() {
    if (!geladen) {
      var css = document.createElement('link');
      css.rel = 'stylesheet'; css.href = basis + 'lib/maplibre-gl.css?v=' + D.v;
      document.head.appendChild(css);
      geladen = skript('lib/maplibre-gl.js?v=' + D.v).then(function () {
        return Promise.all(['pmtiles', 'basemaps', 'mlcontour.min'].map(function (n) { return skript('lib/' + n + '.js?v=' + D.v); }));
      });
    }
    return geladen;
  }

  // Raster (0,25°) als Bild mit einem Pixel je Zelle; MapLibre glaettet es beim Zeichnen (linear)
  function rasterBild(feld) {
    var z = D.zellen, s = D.schritt;
    if (!z.length) { return null; }
    var lo0 = Infinity, lo1 = -Infinity, la0 = Infinity, la1 = -Infinity;
    z.forEach(function (c) { lo0 = Math.min(lo0, c[1]); lo1 = Math.max(lo1, c[1]); la0 = Math.min(la0, c[0]); la1 = Math.max(la1, c[0]); });
    var w = Math.round((lo1 - lo0) / s) + 1, h = Math.round((la1 - la0) / s) + 1;
    var cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    var cx = cv.getContext('2d'), img = cx.createImageData(w, h);
    z.forEach(function (c) {
      var farbe = feld === 'hs' ? c[3] : c[2];
      if (!farbe) { return; }
      var i = (Math.round((la1 - c[0]) / s) * w + Math.round((c[1] - lo0) / s)) * 4;
      img.data[i] = farbe[0]; img.data[i + 1] = farbe[1]; img.data[i + 2] = farbe[2]; img.data[i + 3] = 255;
    });
    cx.putImageData(img, 0, 0);
    var hs = s / 2;
    return { url: cv.toDataURL(), coordinates: [[lo0 - hs, la1 + hs], [lo1 + hs, la1 + hs], [lo1 + hs, la0 - hs], [lo0 - hs, la0 - hs]] };
  }

  function bauen() {
    var protokoll = new pmtiles.Protocol();
    maplibregl.addProtocol('pmtiles', protokoll.tile);
    var gelaende = new pmtiles.PMTiles(basis + 'daten/gelaende.pmtiles?v=' + D.datenV);
    protokoll.add(gelaende);
    var dem = new mlcontour.DemSource({ url: 'pmtiles-dem/{z}/{x}/{y}', encoding: 'terrarium', maxzoom: D.demMaxzoom, worker: false });
    var herkunft = new WeakMap();   // Blob -> z/x/y, fuer die Meldung unten
    dem.manager.getTile = function (url) {   // Hoehenlinien aus derselben PMTiles-Datei statt per URL
      var t = url.split('/').slice(-3).map(Number);
      return gelaende.getZxy(t[0], t[1], t[2]).then(function (r) {
        if (!r) { throw new Error('keine Kachel ' + url); }
        // Kopie: denselben Puffer kann sonst der Hangschatten an seinen Worker uebergeben (dann leer)
        var blob = new Blob([r.data.slice(0)], { type: 'image/webp' });
        herkunft.set(blob, t.join('/'));
        return { data: blob };
      });
    };
    // Dekodieren: createImageBitmap scheiterte in der geneigten Ansicht an einzelnen, gueltigen
    // Kacheln ("source image could not be decoded", 7.12.2026). Einmal wiederholen, Groesse melden.
    var dekodieren = dem.manager.decodeImage;
    dem.manager.decodeImage = function (blob, enc, ac) {
      return dekodieren(blob, enc, ac).catch(function (e) {
        blob.slice(0, 32).arrayBuffer().then(function (b) {
          var k = Array.from(new Uint8Array(b)).map(function (v) { return (v < 16 ? '0' : '') + v.toString(16); }).join(' ');
          console.warn('Höhenlinien: Dekodieren gescheitert, Kachel ' + (herkunft.get(blob) || '?') + ', ' + blob.size + ' B, Anfang ' + k + ': ' + e.message);
        });
        return new Promise(function (ok) { setTimeout(ok, 150); }).then(function () { return dekodieren(blob, enc, ac); });
      });
    };
    dem.setupMaplibre(maplibregl);

    var dunkel = document.documentElement.dataset.theme === 'dark' ||
      (!document.documentElement.dataset.theme && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
    var sch = basemaps.layers('protomaps', basemaps.namedFlavor(dunkel ? 'dark' : 'light'), { lang: 'de' });
    var vor = function (id) { var i = sch.findIndex(function (l) { return l.id === id; }); return i < 0 ? sch.length : i; };
    sch.splice(vor('water'), 0, { id: 'hangschatten', type: 'hillshade', source: 'gelaende',
      paint: { 'hillshade-exaggeration': 0.45, 'hillshade-shadow-color': dunkel ? '#000' : '#4a5560', 'hillshade-highlight-color': dunkel ? '#6a7a85' : '#fff' } });
    sch.splice(vor('roads_tunnels_other_casing'), 0,
      { id: 'flaeche', type: 'raster', source: 'flaeche', paint: { 'raster-opacity': 0.5, 'raster-resampling': 'linear', 'raster-fade-duration': 0 } },
      { id: 'hoehenlinien', type: 'line', source: 'linien', 'source-layer': 'contours', minzoom: 11,
        paint: { 'line-color': dunkel ? 'rgba(210,170,120,.35)' : 'rgba(150,100,50,.45)', 'line-width': ['match', ['get', 'level'], 1, 1, 0.5] } });
    sch.splice(vor('places_subplace'), 0, { id: 'hoehenlinien-text', type: 'symbol', source: 'linien', 'source-layer': 'contours', minzoom: 12,
      filter: ['>', ['get', 'level'], 0],
      layout: { 'symbol-placement': 'line', 'text-size': 10, 'text-font': ['Noto Sans Regular'],
                'text-field': ['concat', ['number-format', ['get', 'ele'], {}], ' m'] },
      paint: { 'text-color': dunkel ? 'rgba(220,190,150,.9)' : 'rgba(130,85,40,.9)', 'text-halo-color': dunkel ? 'rgba(0,0,0,.6)' : 'rgba(255,255,255,.8)', 'text-halo-width': 1 } });
    var halo = dunkel ? '#0f1e24' : '#fff', text = dunkel ? '#e6eef1' : '#123';
    sch.push(
      { id: 'heim', type: 'circle', source: 'heim', paint: { 'circle-radius': 6, 'circle-color': '#0f7fa8', 'circle-stroke-color': halo, 'circle-stroke-width': 2 } },
      { id: 'heim-text', type: 'symbol', source: 'heim', layout: { 'text-field': ['get', 'name'], 'text-font': ['Noto Sans Medium'], 'text-size': 12,
        'text-offset': [0, -1.3], 'text-anchor': 'bottom' }, paint: { 'text-color': '#0f7fa8', 'text-halo-color': halo, 'text-halo-width': 1.5 } },
      { id: 'pulver', type: 'circle', source: 'regionen', filter: ['get', 'geht'],
        paint: { 'circle-radius': 17, 'circle-color': 'rgba(0,0,0,0)', 'circle-stroke-color': '#1f5fd1', 'circle-stroke-width': 3 } },
      { id: 'regionen', type: 'circle', source: 'regionen',
        paint: { 'circle-radius': ['case', ['get', 'zahl'], 13, 7], 'circle-color': ['coalesce', ['get', 'farbe'], '#fff'],
                 'circle-stroke-color': halo, 'circle-stroke-width': 2 } },
      { id: 'regionen-zahl', type: 'symbol', source: 'regionen', filter: ['get', 'zahl'],
        layout: { 'text-field': ['get', 'cm'], 'text-font': ['Noto Sans Medium'], 'text-size': 12, 'text-allow-overlap': true, 'text-ignore-placement': true },
        paint: { 'text-color': ['case', ['get', 'hell'], '#123', '#fff'] } },
      { id: 'regionen-name', type: 'symbol', source: 'regionen',
        layout: { 'text-field': ['get', 'name'], 'text-font': ['Noto Sans Medium'], 'text-size': 13, 'text-offset': [0, 1.5], 'text-anchor': 'top',
                  'symbol-sort-key': ['-', 0, ['get', 'rang']] },
        paint: { 'text-color': text, 'text-halo-color': halo, 'text-halo-width': 1.5 } });

    var bild = rasterBild(D.feld === 'hs' ? 'hs' : 'neu');
    var quellen = {
      protomaps: { type: 'vector', url: 'pmtiles://' + basis + 'daten/basis.pmtiles?v=' + D.datenV,
                   attribution: '<a href="https://www.openstreetmap.org/copyright">© OpenStreetMap</a> · <a href="https://protomaps.com">Protomaps</a>' },
      gelaende: { type: 'raster-dem', url: 'pmtiles://' + basis + 'daten/gelaende.pmtiles?v=' + D.datenV, encoding: 'terrarium', tileSize: 512,
                  attribution: '<a href="https://mapterhorn.com/attribution">© Mapterhorn</a>' },
      linien: { type: 'vector', maxzoom: 15, tiles: [dem.contourProtocolUrl({ multiplier: 1,
                thresholds: { 11: [100, 500], 12: [50, 250], 13: [20, 100], 14: [20, 100], 15: [10, 50] },
                elevationKey: 'ele', levelKey: 'level', contourLayer: 'contours' })] },
      flaeche: bild ? { type: 'image', url: bild.url, coordinates: bild.coordinates }
                    : { type: 'image', url: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=', coordinates: [[0, 1], [1, 1], [1, 0], [0, 0]] },
      regionen: { type: 'geojson', data: D.regionen },
      heim: { type: 'geojson', data: { type: 'FeatureCollection', features: [{ type: 'Feature',
              geometry: { type: 'Point', coordinates: [D.heim[1], D.heim[0]] }, properties: { name: D.heimName } }] } }
    };
    var g = D.gebiet, rand = 0.5;
    karte = new maplibregl.Map({
      container: 'zoomkarteKarte', bounds: D.ausschnitt, fitBoundsOptions: { padding: 30 },
      maxBounds: [[g[0] - rand, g[1] - rand], [g[2] + rand, g[3] + rand]], maxZoom: 16, attributionControl: { compact: true },
      style: { version: 8, glyphs: basis + 'fonts/{fontstack}/{range}.pbf', sprite: basis + 'sprites/' + (dunkel ? 'dark' : 'light'),
               sources: quellen, layers: sch }
    });
    window.__karte = karte;   // fuer die Action "Karte Foto"
    // Fehler mit Quelle und Kachel melden (seit 7.12.2026; MapLibre nennt sonst nur die Ursache)
    karte.on('error', function (e) {
      var t = e.tile && e.tile.tileID && e.tile.tileID.canonical;
      console.warn('Karte: ' + (e.sourceId || '?') + (t ? ' ' + t.z + '/' + t.x + '/' + t.y : '') + ': ' + (e.error && e.error.message || e.error));
    });
    karte.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
    karte.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-right');
    karte.addControl(new maplibregl.GeolocateControl({}), 'top-right');
    ['regionen', 'pulver'].forEach(function (s) {
      karte.on('click', s, function (e) { location.href = e.features[0].properties.link; });
      karte.on('mouseenter', s, function () { karte.getCanvas().style.cursor = 'pointer'; });
      karte.on('mouseleave', s, function () { karte.getCanvas().style.cursor = ''; });
    });
    if (!bild || D.feld === 'aus') { karte.on('load', function () { sicht('flaeche', false); }); }
  }

  function sicht(id, an) { if (karte && karte.getLayer(id)) { karte.setLayoutProperty(id, 'visibility', an ? 'visible' : 'none'); } }

  function feld(f) {
    D.feld = f;
    huelle.querySelectorAll('[data-zfeld]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.zfeld === f ? 'true' : 'false'); });
    if (!karte) { return; }
    if (f === 'aus') { sicht('flaeche', false); return; }
    var bild = rasterBild(f);
    if (bild) { karte.getSource('flaeche').updateImage({ url: bild.url, coordinates: bild.coordinates }); sicht('flaeche', true); }
  }

  function zu(ausVerlauf) {
    if (!huelle || huelle.hidden) { return; }
    huelle.hidden = true;
    document.documentElement.classList.remove('zoomkarte-offen');
    if (!ausVerlauf && history.state && history.state.zoomkarte) { history.back(); }
  }

  function auf() {
    huelle = document.getElementById('zoomkarte');
    huelle.hidden = false;
    document.documentElement.classList.add('zoomkarte-offen');
    if (!(history.state && history.state.zoomkarte)) { history.pushState({ zoomkarte: 1 }, ''); }
    if (karte) { karte.resize(); return; }
    var klein = document.querySelector('#feldWahl button[aria-pressed="true"]');   // Flaeche wie auf der kleinen Karte
    D.feld = klein ? klein.dataset.feld : 'neu';
    if (!huelle.querySelector('[data-zfeld="' + D.feld + '"]')) { D.feld = 'neu'; }
    var hinweis = document.getElementById('zoomkarteLaden');
    hinweis.hidden = false;
    feld(D.feld);
    bibliotheken().then(function () { bauen(); karte.once('load', function () { hinweis.hidden = true; }); })
      .catch(function (e) { hinweis.textContent = 'Karte konnte nicht geladen werden (' + e.message + ').'; });
  }

  knopf.addEventListener('click', auf);
  document.getElementById('zoomkarteZu').addEventListener('click', function () { zu(false); });
  window.addEventListener('popstate', function () { zu(true); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { zu(false); } });
  document.querySelectorAll('[data-zfeld]').forEach(function (b) { b.addEventListener('click', function () { feld(b.dataset.zfeld); }); });
  document.getElementById('zw-schatten').onchange = function () { sicht('hangschatten', this.checked); };
  document.getElementById('zw-linien').onchange = function () { sicht('hoehenlinien', this.checked); sicht('hoehenlinien-text', this.checked); };
  document.getElementById('zw-3d').onchange = function () {
    if (!karte) { return; }
    if (this.checked) { karte.setTerrain({ source: 'gelaende', exaggeration: 1.3 }); karte.easeTo({ pitch: 60 }); }
    else { karte.setTerrain(null); karte.easeTo({ pitch: 0 }); }
  };
  if (location.hash === '#grosse-karte') { auf(); }   // direkt geoeffnet (Lesezeichen, Action "Karte Foto")
})();

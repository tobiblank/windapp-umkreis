# Wohinfahrma – Schnee

*Gebaut am 8.11.2026, seit dem Abend mit echten Daten; am 11.11.2026 abgeglichen (README.md, „Abgleich mit echten Daten“).* Ergänzung zu `README.md`.

Zweiter Modus in Wohinfahrma für Skitourengeher und Freerider, nur Alpen: Wo liegt in den nächsten Tagen frischer Schnee, und wo wird es schön? Dazu Schneehöhe, Neuschnee, Wetter und – immer sichtbar, aber nicht in der Wertung – die Lawinenwarnstufe.

## Grundsatz Lawine

Die App sagt „wo liegt guter Schnee“, nie „wo ist es sicher“. Die Warnstufe geht **nicht** in Sortierung oder Farbe der Bewertung ein. Seit 10.11.2026 (Wunsch Tobias) steht ab **Stufe 3 ein Warndreieck** ⚠ bei der Region: im Abzeichen der Kachel, in der Wochenansicht, als Textzeile bei Pulvertagen, im Lawinenblock, auf der Stundenseite und im Teilen-Text. Ab **Stufe 4** ist der Tag zusätzlich rot umrandet. Die Erklärungen unter der Karte (Fläche, Punkte, Männchen, Quellen) sind seit 28.11.2026 eingeklappt („Erklärung zur Karte“, Wunsch Tobias), im Wind-Modus ebenso. **Auf der Karte kein Lawinenzeichen** (seit 25.11.2026, Wunsch Tobias): Vom 10. bis 24.11.2026 stand ein Dreieck am Kartenpunkt (orange bzw. rot, bei „alle Tage“ die höchste Stufe heute/morgen; am 24.11.2026 noch als eigener Link zur Lawinenlage des Tags). Bei Stufe 3, im Hochwinter fast der Normalfall, stünde es fast überall, und es gehörte oft zu einem anderen Tag als der Punkt (Pulvertag). Erwogen und vorerst verworfen: die Fläche nach Warnstufe färben (EAWS-Mikroregionen als dritte Flächenwahl neben Neuschnee und Schneehöhe; Haken: Farben, Lücken ohne Bericht, nur eine Farbe bei Stufen nach Höhe oder Tageszeit, grün liest sich wie „sicher“). Der Platz in der Rangliste bleibt. Seit 13.11.2026 (Wunsch Tobias) fährt das **Männchen** auf der Karte nicht zu Regionen ab **Stufe 4** (`MAENNCHEN_NEIN_AB` in `lib/lawine.php`; bei „alle Tage“ die höchste Stufe heute/morgen): Ist die beste Region mit Pulvertag dort, zeigt es erst hin, schüttelt den Kopf („Naa, Stufe 4!“, roter Puls, ein tiefes „Nö“ als Ton) und fährt dann zur besten Region mit höchstens Stufe 3; gibt es keine, zuckt es mit den Schultern. Begründung für Stufe 3: Laut Lawinenwarndienst Bayern geschahen in den Bayerischen Alpen seit 1993/94 48 % der 52 tödlichen Lawinenunfälle bei Stufe 3 (`lawine_warnung()` in `lib/lawine.php`). Ohne Bericht kein Dreieck. Seit 28.11.2026 (Wunsch Tobias; ein Bericht gilt nur für einen Tag, mit Tendenz für den nächsten): Am Tag nach dem letzten Bericht steht statt „LWS –“ die **Tendenz** aus diesem Bericht („Tendenz →“, im Lawinenblock und auf der Stundenseite „Tendenz → gleichbleibend laut Bericht vom …“), bewusst als gestricheltes Kästchen ohne EAWS-Farbe, weil es keine Gefahrenstufe ist (`lawine_tendenz()`, CAAML v6 `tendencyType` increasing/steady/decreasing mit eigener `validTime`; nur der Typ, der Text wird nicht gedeutet). Bis 17 Uhr ist das morgen, danach übermorgen. Danach steht in der Kachel nichts mehr (unsichtbarer Platzhalter, damit die Zeilen gleich hoch bleiben); „LWS –“ nur noch heute und morgen ohne Bericht bzw. bei nicht freigegebenen Diensten. Geprüft am 28.11.2026 an echten Dateien: `tendencyType` liefern Euregio, Kärnten und Lombardei; das SLF nur einen Kommentar ohne Typ und ohne `validTime` (seit 28.11.2026, Wunsch Tobias, steht er dann im Wortlaut da, kursiv in Anführungszeichen, unverändert bis auf entfernte HTML-Tags; gilt für die 24 h nach dem Bericht; die Kachel zeigt nur „Tendenz“ ohne Pfeil, der Text im Tooltip); Geprüft am 4.12.2026: Salzburg (EAWS-Sammlung) liefert `tendencyType`; Bayern nur einen englischen Satz ohne Typ (EAWS-Sammlung, „Not much has changed.“). Englische Freitexte zeigt die App nicht (Katalogfeld `"sprache": "en"` bei Bayern, Salzburg, Lombardei, `lawine_ohne_fremdtext()`); bei Bayern steht am Folgetag deshalb keine Tendenz. Vorarlberg ungeprüft. Seit 24.11.2026 nennt die Stundenseite eines Tags ohne Bericht die Tage mit gültigem Bericht und deren Stufe, verlinkt (Anlass: Oberengadin mit ⚠ auf der Karte, aber „kein gültiger Lagebericht“ am Pulvertag Do). Sie steht als eigenes Abzeichen in den offiziellen EAWS-Farben daneben (Kachel „LWS 3“, im Lawinenblock und auf der Stundenseite „Gefahrenstufe 3“ wie im Bericht), mit Link zum Bericht und Ausgabezeit, nur für Tage mit gültigem Bericht (meist heute und morgen). Keine eigene Hochrechnung. Die Bewertung nutzt deshalb eine **Blau-Skala** statt Grün/Gelb/Rot. Fester Hinweis oben auf der Seite (seit 28.11.2026, Wunsch Tobias, eingeklappt in „Hinweise: Lawinenlage ohne Gewähr · Höhe ab morgen geschätzt“, zusammen mit dem Hinweis zur Höhe; Störungen des Abrufs stehen weiter offen), je Region, im Teilen-Text, auf der Stundenseite und im Impressum (`LAWINE_HAFTUNG`, seit 10.11.2026 nach den Hinweisen des LWD Bayern): „Die Lawinenlage stammt vom Warndienst, ohne Gewähr. Sie ersetzt weder den aktuellen Lagebericht auf dessen Website noch die eigene Beurteilung vor Ort. Wohinfahrma bewertet nur Schnee und Wetter.“

## Stand

| Baustein | Status |
|---|---|
| Seite `server/web/schnee.php` | Umkreis 100–800 km Straße, Standort, Tag (alle Tage oder ein Tag) und Priorität (seit 10.11.2026: Pulver + Sonne, Neuschnee, Fahrzeit; seit 24.11.2026 dazu Schneehöhe; vorher eine Auswahl „Sortierung“ mit Fahrzeit darin, `nach=km` gilt weiter), Ansichten Kacheln (Zeitraum nach Wochentagen, z. B. „Heute – So“ und „Mo – Do“; bis 12.11.2026 „Heute – Übermorgen“ und „Tag 3 – 7“) und Tabelle 7 Tage (bis 12.11.2026 „Liste“ und „Woche“; umbenannt nach Rückmeldung eines Nutzers, auch im Wind-Modus, `zeitraum_namen()` in `lib/design.php`), Deine Regionen (seit 13.11.2026, siehe unten), Karte mit Punkten in einer Neuschnee-Farbskala (seit 9.11.2026: grau, hellblau, blau, violett, magenta ab 50 cm, `SCHNEESKALA` in `lib/karte.php`, mit weichem Farbfeld je Region und Legende; Zahl: Neuschnee im Zeitraum bzw. am gewählten Tag in cm; Ring = Pulvertag; seit 18.11.2026 Relief der Alpen darunter und als Fläche wahlweise die Schneehöhe, siehe „Relief“ und „Neuschnee-Raster“) und Männchen (seit 9.11.2026 animiert wie im Wind-Modus: zeigt auf die beste Region mit Pulvertag, Juchhu, fährt im Bus mit Ski auf dem Dach hin, am Ziel stecken Ski im Schnee und es schneit; an Regionen mit Pulvertag fallen Flocken, mehr bei mehr Neuschnee; ohne Pulvertag Schulterzucken), Kacheln mit allem auf einen Blick: Wetter (☀ ⛅ ☁, ❄ bei Schneefall am Tag), Neuschnee je Tag (24 h bis 8 Uhr, seit 9.11.2026), Schneehöhe, LWS, darunter klein die Spanne aus dem Ensemble; Wind und Gründe im Tooltip und auf der Stundenseite. Darunter nur für gute Tage Abfahrt, Details und Teilen; Lawinenlage einklappbar, geteilte Ansicht `?region=…&nach=…`. `noindex` |
| Stundenseite `server/web/schnee_stunden.php` | Seit 9.11.2026 neu aufgebaut (vorher Textblock, Bergsilhouette, vier Höhenlinien; unübersichtlich): oben das Urteil „(Kein) Pulvertag“ mit allen fehlenden Gründen, darunter beide Regeln einzeln mit Wert und Schwelle (`schnee_kriterien()`; seit 16.11.2026 als zwei große Kacheln, erfüllt blau umrandet, sonst gelb; Wunsch Tobias: Neuschnee 72 h ging als kleine Zeile unter), dann Kennzahlen als Kacheln (Neuschnee 24 h mit Spanne des Ensembles, Schneefallgrenze, Nullgrad, Schneehöhe, Himmel, Wind am Kamm, Böen). Ein Diagramm mit einer Zeitachse: Niederschlag je Stunde auf Tourhöhe, blau als Schnee, grau als Regen, in Abschnitten von 8 bis 8 Uhr mit der Summe darüber (wie die Tagesknöpfe), Strich „jetzt“; darunter nur die Schneefallgrenze gegen Tour- und Talhöhe. Lawinenlage mit Expositionsrose |
| Schalter Wind · Schnee | im Kopf beider Seiten; es sind zwei Seiten, nicht ein Formular. Die Wind-Seite merkt sich ihre Wahl wie bisher, die Schnee-Seite merkt sich keine Auswahl im Browser, nur die Sterne für „Deine Regionen“ (seit 13.11.2026) |
| Katalog `daten/schneeregionen.json` | 9 Regionen ab Inning: Werdenfels, Allgäu/Oberstdorf, Kühtai/Sellrain, Stubai, Zillertal/Tux, Arlberg, Ötztal/Obergurgl, Ahrntal, Oberengadin. Seit 9.11.2026 dazu Kitzbüheler Alpen, Osttirol (Kals, Matrei), Gastein/Rauris (Salzburg), Nassfeld/Karnische Alpen (Kärnten), Schladminger Tauern/Sölktäler (Steiermark), danach Salzburg aufgeteilt (Obertauern, Lungau, Saalbach/Glemmtal, Hochkönig zusätzlich zu Gastein/Rauris): 18 Regionen; danach Lechtaler Alpen, Lenggries/Isarwinkel, Spitzingsee, Berchtesgadener Alpen, Sterzing/Wipptal, Martelltal, Brixen, Pustertal (Antholz, Gsies), Livigno, Sulden: 28 Regionen; seit 10.11.2026 (Wunsch Tobias) Achensee/Rofan, Tuxer Alpen West, Fieberbrunn/Pillersee, Seefeld/Leutasch, Ehrwald, Tannheimer Tal, Kleinwalsertal (Vorarlberg), Pitztal/Kaunertal, Silvretta/Galtür, Kaprun/Kitzsteinhorn: 38 Regionen, IDs mit „EAWS-Regionen zuordnen“, Stationen und SNOWGRID-Punkte mit den Actions geprüft, Anfahrten gegen das DEM geprüft (Höhe im Log). Wildschönau/Alpbachtal bewusst nicht, liegt in denselben Mikroregionen wie „Kitzbüheler Alpen“ und kaum 15 km davon; Mikroregion-IDs aus der Tiroler Stationsdatei bzw. aus EAWS-Berichten vom April 2026. Punkte, Tour- und Talhöhen geschätzt. Prüfung `schneeregionen_pruefen()` |
| Bewertung `server/web/lib/schnee.php` | siehe „Bewertung“ |
| Lagebericht `server/web/lib/lawine.php` | liest CAAML v6 als JSON und XML, je Mikroregion Stufe (auch über/unter Höhengrenze), Probleme mit Expositionen und Höhe |
| Sammler | Quellen `schnee_vorhersage`, `schnee_ensemble`, `lawine` mit `--schnee <katalog>`; `--nur a,b` für einzelne Quellen |
| Action `sammeln.yml` | wie bisher 5:25 und 17:25 UTC, dazu 7:40 UTC nur `lawine` und `schnee_vorhersage` (Morgen-Update der Berichte) |
| Abruf auf dem Server (seit 13.11.2026) | `lawine_holen.php` mit `server_abruf()` aus `lib/abruf.php`: Lageberichte und Stationen direkt vom Hetzner-Server, angestoßen von `melden.php` auf ammerseewind.de etwa alle 30 Minuten. Siehe „Abruf auf dem Server“ |
| Fahrzeiten | `fahrzeiten.php` nimmt den Schnee-Katalog als zweites Argument; gemeinsame `fahrzeiten.json`, ids müssen in beiden Katalogen verschieden sein (Test prüft das) |
| Deploy | lädt `daten/schneeregionen.json` als `lib/schneeregionen.json` hoch |
| Impressum, Datenschutz | Quellen ergänzt (SLF, Lawinen.report), Haftungssatz |
| Helfer `server/lawine_regionen.php` | `php server/lawine_regionen.php <data_dir> [suchtext]` listet regionID und Name aus den gesammelten Berichten |
| Tests | `tests/test_schnee.php` (am Ende von `test.php`): Katalog, Neuschnee je Stunde, CAAML JSON/XML, Sammler mit Freigabe und 404, Bewertung, Lage je Region, Fahrzeiten, Seiten |

| Messstationen (seit 9.11.2026) | `lib/stationen.php`, Sammler-Quelle `stationen` (stündlich als Cronjob, in der Action bei jedem Lauf, auch um 7:40 UTC; SLF IMIS seit 23.11.2026 nur vom Server, ein- bis zweimal am Tag). Gemessene Schneehöhe und ihre Änderung in 24 h je Region unter den Kacheln (nur im ersten Zeitraum, heute bis übermorgen) und auf der Stundenseite für heute, siehe „Messstationen“ |

| Orte auf der Karte (seit 10.11.2026) | Schnee-Modus: feste Auswahl von Tobias `KARTE_ORTE_SCHNEE` in `lib/karte.php` (Salzburg, Wien, Innsbruck, Bozen, Livigno, Oberstdorf, St. Anton, Bad Tölz, Garmisch), immer gezeigt, sofern im Ausschnitt; vor den Regionsnamen gesetzt (die weichen aus) und über den Regionspunkten gezeichnet. Danach weitere Orte aus `KARTE_ORTE_SCHNEE_LUECKEN` (rund 40, z. B. Kufstein, Lienz, Villach, Meran, Chur, Linz), nur wo sie keinen Punkt, Namen oder festen Ort verdecken; im dichten Tiroler Mittelteil bleibt dafür kaum Platz. Wien liegt erst ab einem größeren Umkreis im Ausschnitt. Wind-Modus: `KARTE_ORTE`, große Städte immer, Alpenorte ab einem Ausschnitt bis 10 Längengrade, nur wo nichts verdeckt wird. Koordinaten aus dem Gedächtnis, auf rund 1 km |

Nicht gebaut: Verlauf über die Abrufe, Mikroregionen als Polygone auf der Karte, Roadtrip. Zoombare Karte seit 7.12.2026, siehe „Große Karte“.

## Neuschnee-Raster (Karte)

Seit 9.11.2026. Die Karte zeigt den Neuschnee nicht nur an den Regionen, sondern als Fläche über die Alpen; seit 18.11.2026 wahlweise die Schneehöhe (Idee: PowderGuide-Map).

- **Gitter:** 0,25° (rund 25 km), nur Punkte im groben Alpenumriss `SCHNEE_RASTER_UMRISS` (`lib/schnee.php`, von Hand nach dem Alpenbogen gezogen, nicht die Grenze der Alpenkonvention): 294 Punkte von den Seealpen bis zum Wienerwald.
- **Abruf:** Sammler-Quelle `schnee_raster`, Open-Meteo `forecast` ohne `models` (best_match), nur `precipitation, snowfall, snowfall_height, freezing_level_height`, seit 18.11.2026 dazu `snow_depth`, `past_days=1`, 8 Tage, `elevation` 2.000 m. Drei Abrufe zu je 100 Orten, vor jedem eine Minute Pause (Minutenlimit), in den Läufen um 5:25 und 17:25 UTC, nicht um 7:40. Der Lauf dauert dadurch rund drei Minuten länger (`timeout-minutes` 30).
- **Gespeichert** wird je Punkt nur der Neuschnee je Tag (24 h bis 8 Uhr MEZ) auf 2.000 m, mit derselben Rechnung wie bei den Regionen (`schnee_raster_eintrag()`), und seit 18.11.2026 die Schneehöhe im Modell um 8 Uhr je Tag in cm (`hs`), wenige KB je Lauf. Läufe davor haben kein `hs`; dann fehlt die Wahl „Schneehöhe“. Die Seite liest das mit `schnee_raster_laden()`, höchstens 36 Stunden alt.
- **Karte:** je Zelle ein Rechteck in der Neuschnee-Farbe, leicht weichgezeichnet; Summe im Zeitraum oder der gewählte Tag, wie bei den Punkten. Die Punkte behalten ihren Wert auf Tourhöhe. Ohne Raster wie vorher ein weicher Fleck je Region.
- **Schneehöhe** (seit 18.11.2026): Wahl „Fläche: Neuschnee · Schneehöhe · aus“ unter der Karte (`feldWahl`, gemerkt in `wohinfahrma_schneefeld`: `an` = Neuschnee wie bisher, `hs`, `aus`). Schneehöhe am gewählten Tag, sonst am ersten Tag des Zeitraums (nach 13:30 Uhr morgen), keine Summe. Eigene Farbskala Türkis bis Petrol (`SCHNEEHOEHE_SKALA` in `lib/karte.php`, 0–250+ cm, unter 2 cm keine Farbe), bewusst nicht das Blau-Violett des Neuschnees, mit eigener Legende; die Punkte zeigen weiter den Neuschnee. Fußzeile: kein Messwert, im Gebirge oft deutlich unter den Stationen (Abgleich 11.11.2026), nur für „wo mehr, wo weniger“. Die Rechteck-Kacheln zeigen den Wert im Tooltip.
- **Grenzen:** 25 km sind in den Alpen grob, Täler und einzelne Kämme verschwimmen; ein Modell statt des Mittels. Feste Höhe statt Gelände, sonst zeigen Täler Regen und Kämme Schnee.
- **Kontingent:** Zählt Open-Meteo jeden Ort einzeln (vermutet, nicht geprüft), sind das rund 600 Aufrufe am Tag zusätzlich. `snow_depth` ist die fünfte Variable; laut Open-Meteo zählen erst mehr als 10 Variablen als weiterer Aufruf (aus dem Gedächtnis, nicht geprüft).

## Relief (Karte)

Seit 18.11.2026 (Wunsch Tobias, angeregt von der PowderGuide-Map; Variante „Relief unter die jetzige Karte“ statt einer Kartenbibliothek). Nur im Schnee-Modus.

- **Bild:** `server/web/relief.webp`, Graubild 2.560 × 1.536 Pixel, rund 450 KB, Länge 4,2–18,3° Ost, Breite 43,1–49,3° Nord. 128 = eben, dunkler = Schatten, heller = Sonnenhang; Licht von Nordwesten (315°, 45° hoch), Höhen zweifach überhöht, weicher Rand. Lage der Ecken als Kacheln in `relief.json`.
- **Gebaut** von `tools/relief_bauen.py` in der Action „Relief bauen“ (bei Änderungen am Skript und von Hand); sie legt Bild und `relief.json` in den Branch, auf dem sie läuft. Ihr Commit stößt kein Deploy an. Quelle: Terrarium-Kacheln (Mapzen Terrain Tiles, AWS Open Data) in Zoomstufe 8, rund 425 m je Pixel. Ein erster Versuch als Schwarz/Weiß mit Alpha hatte 2,9 MB.
- **Karte:** `relief_svg()` in `lib/karte.php` legt das Bild als `<image>` über das Land und unter die Flächen. Kacheln und `karte.svg` sind beide Mercator, also nur verschieben und strecken. CSS `mix-blend-mode: hard-light`, `opacity: .6`: dunkelt und hellt auf heller und dunkler Karte; Grau 128 ändert nichts. Außerhalb des Bilds nichts. Seit 7.12.2026 hat auch die Wind-Karte ein Relief (gröberes Europabild `relief_europa.webp`, siehe README, „Karte“); dieselbe Action baut beide (`relief_bauen.py alpen|europa`), die json enthält dazu `rand_px`.
- **Quellenangabe** (Pflicht laut Tilezen): unter der Karte kurz, im Impressum voll (EU-DEM/Copernicus, SRTM und GMTED2010/USGS, ETOPO1/NOAA).
- **Grenzen:** Beim kleinsten Ausschnitt (2,5 Längengrade) wird das Bild weich; feiner ginge Zoomstufe 9 mit rund viermal so großer Datei. Kein Zoomen in der Karte.

## Zoombare Karte (Recherche 7.12.2026)

Auftrag Tobias: eine detaillierte, zoombare topografische Karte für den Schnee-Modus. Nur recherchiert, nichts gebaut, nichts gemessen.

**Bausteine, die passen** (alles ohne Kachelserver, als statische Dateien auf Hetzner):

| Baustein | Was | Lizenz, Stand |
|---|---|---|
| MapLibre GL JS | Kartenbibliothek (WebGL), Hangschatten aus Höhenkacheln (`raster-dem`, Terrarium), 3D-Gelände möglich | Open Source |
| PMTiles | eine Datei je Kartenschicht; der Browser holt per HTTP-Range-Anfrage nur die nötigen Kacheln, kein Server-Programm nötig. Braucht Range-Anfragen beim Webspace (Apache kann das; auf Hetzner Webhosting S ungeprüft) | Open Source |
| Protomaps Basemap | Grundkarte aus OpenStreetMap (Orte, Straßen, Gewässer, Namen) als PMTiles; Planet rund 120 GB, mit `pmtiles extract --bbox … --maxzoom …` ein Ausschnitt; jede Zoomstufe verdoppelt etwa die Größe. Beispiele aus den Quellen: Berlin bis z15 84 MB, Apulien bis z14 rund 200 MB. Alpen: nicht gemessen (`--dry-run` zeigt die Größe ohne Download) | Daten ODbL (OpenStreetMap nennen) |
| Mapterhorn | Höhenkacheln (Terrarium, WebP, 512 px) als PMTiles, Projekt von Oliver Wipfli (früher MapLibre), gefördert von NLnet. Global 30 m (Copernicus GLO-30) bis z12, darüber regionale Dateien bis z17. Laut mapterhorn.com: Österreich 1 m, Bayern 1 m, Schweiz 2 m, Slowenien 0,5 m, Frankreich 5 m (teils 1 m), Italien 10 m (Südtirol 2,5 m, Trentino, Lombardei, Piemont 5 m, Aosta 2 m). Ausschnitt mit `pmtiles extract`, Zusammenführen mit `pmtiles merge`. Ob man `tiles.mapterhorn.com` direkt in einer App nutzen soll, steht nirgends | Lizenz und Pflichtangaben je Quelle in `attribution.json` (nicht abrufbar gewesen); vor dem Einbau lesen |
| maplibre-contour | Höhenlinien im Browser aus denselben Höhenkacheln, keine eigene Datei nötig | Open Source |

**Hangneigung** (für Skitouren das Wichtigste auf einer Karte, Klassen ab 30°, 35°, 40° wie bei Outdooractive u. a.):

- swisstopo „Hangneigungsklassen ab 30°“ (WMTS, frei, Quelle nennen). Laut Beschreibung aus swissALTI3D und Modellen aus Frankreich, Italien, Österreich und Deutschland; wie weit über die Schweiz hinaus: ungeprüft.
- Selbst rechnen: aus den Mapterhorn-Höhen in einer Action eigene Hangneigungs-Kacheln (wie `relief_bauen.py`), als PMTiles. Hinweis nötig: Planungshilfe, keine Sicherheitsaussage (Grundsatz Lawine).

**Fremde Kartendienste statt eigener Dateien** (weniger Arbeit, aber Abrufe von den Geräten der Besucher an fremde Server; bisher „keine fremden Server im Browser“, Datenschutzerklärung müsste geändert werden):

- basemap.at (Österreich, auch Grau mit Höhenlinien und Geländeschummerung, CC BY 4.0, „Datenquelle: basemap.at“ mit Link), basemap.de Schummerung (Deutschland, CC BY 4.0), swisstopo (Schweiz, frei mit Quellenangabe, Fair Use). Jeweils nur ein Land; Italien fehlt.
- OpenTopoMap (ganze Alpen, Höhenlinien und Schummerung, CC-BY-SA): von Spenden getragene Server mit eigener Nutzungsregel (Text nicht gelesen).

**Vorschlag:** eigene zoombare Karte nur im Schnee-Modus, als zusätzliche Ansicht („Karte vergrößern“); die jetzige SVG-Karte mit Männchen bleibt. MapLibre mit Protomaps-Ausschnitt Alpen (bis etwa z13) und Mapterhorn-Ausschnitt (Hangschatten, Höhenlinien), darüber Regionen, Neuschnee- und Schneehöhenraster, später Hangneigung. Erst mit `--dry-run` die Größen messen und die Range-Anfragen auf Hetzner mit einer kleinen Datei prüfen.

### Große Karte (seit 7.12.2026, live)

Wunsch Tobias nach der Probe („gefällt mir“). Unter der kleinen Karte in `schnee.php` der Knopf „⤢ Große Karte (zoombar)“, nur wenn `karte/daten/basis.pmtiles` auf dem Server liegt (`ZOOMKARTE_DATEI`). Er öffnet eine Vollbild-Ansicht; erst dann lädt `karte/zoomkarte.js` MapLibre und die übrigen Bibliotheken (rund 1,1 MB, danach aus dem Cache), die normale Seite wird nicht langsamer. Zurück-Taste, „✕ Schließen“ und Esc schließen sie; `schnee.php#grosse-karte` öffnet sie direkt.

- **Inhalt:** dieselben Werte wie die kleine Karte, als JSON in der Seite (`zoomkarte-daten`): Regionen im Umkreis (bzw. Deine Regionen) mit Neuschnee-Farbe und Zahl, Ring = Pulvertag, Antippen öffnet die Stundenseite; Standort (Inning bzw. eigener); Fläche Neuschnee oder Schneehöhe aus dem 0,25°-Raster (ein Pixel je Zelle als Bild, von MapLibre weich gezeichnet, Deckkraft 0,5), Wahl wie auf der kleinen Karte (übernimmt deren Einstellung beim Öffnen). Dazu Grundkarte (OpenStreetMap, Stil „light“ bzw. „dark“ nach Hell/Dunkel), Hangschatten, Höhenlinien (ab z11, Beschriftung ab z12), 3D. Ausschnitt beim Öffnen: alle Regionen und der Standort.
- **Daten:** Action „Karte bauen“ (`.github/workflows/karte-bauen.yml`, von Hand), Gebiet `ZOOMKARTE_GEBIET` = 9,3–15,1° O, 45,9–48,2° N (alle Schnee-Regionen und Inning; Test prüft beides und den Gleichlauf mit der Action). Grundkarte Protomaps-Build bis z13 (358 MB), Höhen Mapterhorn `planet` bis z12 (422 MB), Schriften (Noto Sans, lateinisch und kyrillisch) und Symbole hell/dunkel unter `<WEB_DIR>/karte/`. Neu bauen ersetzt die Dateien; die Seite hängt deren Änderungszeit an die Adresse. Die Probe-Dateien (`karte-probe/`, `karte-probe.php`) hat der erste Lauf gelöscht. Speicherplatz laut konsoleH danach 3 von 10 GB (Screenshot Tobias, 7.12.2026).
- **Fotos:** Action „Karte Foto“ (Chromium mit SwiftShader, Branch `karte-foto`, fünf Ansichten hell/dunkel/geneigt). Erster Lauf: Karte leer, weil das nachgeladene MapLibre-CSS `.maplibregl-map { position: relative }` setzt und den Container auf Höhe 0 brachte; jetzt per Id. Geneigt (Stubai, z12, 55°) meldet Chromium „source image could not be decoded“ für einige Kacheln am Horizont; ungeklärt, Bild sieht richtig aus.
- **Speicher der Seite:** Mit echten Daten (Action „Daten prüfen“, Eingabe `seiten`, `memory_limit` 192M) liegt die Spitze von `schnee.php?km=800` bei 182 MB, vor dem Teil mit den Karten; am Ende 4 MB. Am 7.12.2026 zeigte die Seite einmal die Speicher-Fehlerseite (Foto-Lauf). Seitdem gibt sie die Rohdaten nach der Rangliste frei; die Spitze beim Laden bleibt aber knapp unter dem Limit (offen). `schnee.php` schreibt die Werte als Kommentar ans Ende („Speicher: … MB, am Ende … MB“).
- **Offen:** Legende der Farben in der großen Karte; Hangneigung; Wind-Modus; Lizenzangaben je Höhenquelle bei Mapterhorn.

### Probe (7.12.2026)

Live unter `wohinfahrma.de/karte-probe.php` (nicht verlinkt, noindex), nur Ausschnitt 10,6–12,0° O, 47,0–47,75° N (Werdenfels, Walchensee, Karwendel, Innsbruck, Achensee). Bibliotheken im Repo (`server/web/karte-probe/lib`: MapLibre GL JS 5.24.1, pmtiles 4.5.0, @protomaps/basemaps 5.7.2 mit Stil „light“ auf Deutsch, maplibre-contour 0.2.0, alle BSD-3). Daten legt die Action „Karte Probe“ ab (nicht im Repo, `<WEB_DIR>/karte-probe/`): `daten/basis.pmtiles` (Protomaps-Build 20261207, bis z14, 52 MB), `daten/gelaende.pmtiles` (Mapterhorn `planet` bis z12 und `6-33-22`/`6-34-22` z13–14 zusammengeführt, rund 615 MB), Schriften (Noto Sans, nur lateinische Bereiche) und Symbole aus `protomaps/basemaps-assets`. Höhenlinien rechnet maplibre-contour im Browser aus derselben Datei (`getTile` des DEM-Managers auf PMTiles umgebogen, DEM bis z12; Abstand z13 20/100 m, z15 10/50 m). Wahl Hangschatten, Höhenlinien, 3D. Regionspunkte aus dem Katalog, Antippen öffnet die Stundenseite. Fotos mit der Action „Karte Foto“ (Chromium, Branch `karte-foto`): keine Fehler in der Konsole.

**Hetzner:** Range-Anfragen gehen (HTTP 206, `Accept-Ranges: bytes`, kein gzip trotz `Accept-Encoding`). `.htaccess` setzt den Typ für `.pmtiles`/`.pbf` und `no-gzip` für `.pmtiles`.

**Größen** (`pmtiles extract --dry-run`, 7.12.2026; Schnee-Gebiet = 9,4–15,0° O, 46,0–48,0° N; Alpen = 5,8–16,6° O, 44,0–48,4° N):

| Datei | z10 | z11 | z12 | z13 | z14 | z15 |
|---|---|---|---|---|---|---|
| Grundkarte Schnee-Gebiet | 37 MB | 75 MB | 160 MB | 315 MB | 568 MB | 1,0 GB |
| Grundkarte Alpen | | | 572 MB | 1,2 GB | 2,3 GB | |
| Höhen Schnee-Gebiet (bis z12 aus `planet`) | 43 MB | 113 MB | 405 MB | | | |
| Höhen Alpen (bis z12) | 110 MB | 316 MB | 1,2 GB | | | |
| Höhen Schnee-Gebiet, nur z13 (`6-33-22` + `6-34-22`) | | | | 1,1 GB | | |
| dto. z13–14 | | | | | 5,6 GB | |

Webhosting S hat laut Hetzner-Seite vermutlich 10 GB (für alle Domains, Mails, Daten, also auch ammerseewind.de; ungeprüft, welcher Wert für diesen Vertrag gilt), Mehrverbrauch 1,09 € je GB und Monat, Zusatz 1 € je 10 GB. Sinnvoll wirkt: Grundkarte bis z13 und Höhen bis z12 fürs Schnee-Gebiet, zusammen rund 0,7 GB; die Höhenlinien bleiben bei z12 als Grundlage brauchbar, Hangschatten in z14 wird etwas weicher. Mapterhorn-Version 0.0.13 laut `download_urls.json`.

**Offen:** Lizenzangaben je Höhenquelle bei Mapterhorn (`attribution.json` war nicht abrufbar); Grundkarte und Höhen regelmäßig erneuern?; Neuschnee- und Schneehöhenraster, Lawinenlage, Hangneigung als Schichten; wie die Karte in `schnee.php` eingebunden wird.

## Messstationen

Seit 9.11.2026. Im Katalog `messnetze` (`{id: {art, name, kurz, abruf, url, lizenz, stationen?}}`; `art` = `lwd-geojson` (Standard, eine Datei aller Stationen), `geosphere`, `meteoswiss`, `suedtirol`, `snowgrid`) und je Region `stationen` (`{netz: [id, …]}`, Reihenfolge = Anzeige). Der Sammler holt je Netz einen Abruf (MeteoSchweiz und Südtirol: einen je Station) und speichert nur die genannten Stationen.

- **Tirol** (`tirol`): Datensatz „Wetterstationsdaten Tirol“ (Land Tirol, LWD und Hydrographischer Dienst Tirol) auf data.gv.at, CC BY 4.0, stündlich. Felder an der Datei vom 9.11.2026 11:00 Uhr gesehen: 221 Stationen, 120 mit Schneehöhe; je Station `plot`, `name`, `LWD-Region` (EAWS-Mikroregion, z. B. „AT-07-22 Stubaier Alpen Mitte“), `date`, `HS` (Schneehöhe cm), `HSD24`/`HSD48`/`HSD72` (Änderung der Schneehöhe, mit Setzung, also kein Neuschnee), `LT`, Höhe als dritte Koordinate. Abruf-URL `wiski.tirol.gv.at/lawine/produkte/ogd.geojson`, am 11.11.2026 bestätigt (36 von 36 Stationen).
- **Gewählt** am 9.11.2026 nach Nähe zum Vorhersagepunkt und Höhe nahe der Tourhöhe: Kühtai/Sellrain Gossenkölle, Lampsenspitze, Breiter Grieskogel; Stubai Schöckbichl, Eissee (Stubaier Gletscher), Dresdner Hütte; Zillertal/Tux Tuxerjoch, Wandspitze, Lämmerbichlalm; Arlberg Ulmerhütte, Gampberg, Kapall; Ötztal/Gurgl Rosskar, Sonnbergalm. Franz-Senn-Hütte bewusst nicht (meldete −1,3 cm).
- **Plausibilität** (`stationen_wert()`): Schneehöhe unter −0,5 cm oder über 15 m fällt weg, leicht negativ zählt als 0; Änderung über 150 cm in 24 h wird leer (gesehen: −23 cm bei 0 cm Schnee); älter als 12 h mit Zeit, älter als 72 h nicht mehr.
- **Ohne eigene Stationen:** Werdenfels und Allgäu (Lawinenwarndienst Bayern ohne offene Schnittstelle gefunden; Tiroler bzw. Vorarlberger Stationen jenseits der Grenze), Oberengadin bis 23.11.2026 nur Samedan, seitdem dazu drei IMIS-Stationen des SLF (siehe „SLF IMIS“).
- **Südtirol** (`suedtirol`, seit 9.11.2026 eingebaut): Open-Data-Dienst des Landeswetterdiensts (`geoservices.buergernetz.bz.it/services/meteo/v1/`, CC0). Eine Zeitreihe je Station (`timeseries?station_code=…&sensor_code=HS&date_from=…&date_to=…`, YmdHi in Ortszeit), Antwort `[{DATE: "2026-11-09T12:30:00CET", VALUE}]`, neueste zuerst. Auf aperem Boden zeigen manche Pegel −1 bis −3 cm; bis −5 cm gilt als 0. Ahrntal: Rein/Tristenboden 2.450 m, Weißenbach/Fadner Alm 2.155 m, Prettau/Merbalm 2.006 m (gewählt mit „Stationen suchen“, 12 Südtiroler Stationen mit Schneepegel im Umkreis der Euregio-Regionen).
- **SNOWGRID** (`snowgrid`, seit 9.11.2026 eingebaut): Schneedeckenmodell SNOWGRID-CL von GeoSphere Austria (CC BY 4.0), 1-km-Raster, Tageswert bis gestern, nur Österreich (außerhalb null). **Kein Messwert**: steht auf der Seite in einer eigenen Zeile „Schneehöhe im Modell, Stand …“ mit Änderung zum Vortag. Ein Abruf für alle Punkte (`/v1/timeseries/historical/snowgrid_cl-v2-1d-1km?parameters=snow_depth&lat_lon=…&lat_lon=…`, Features in derselben Reihenfolge, Meter). Je österreichische Region ein Punkt in Tourhöhe und einer in mittlerer Höhe (Kühtai nur Tourhöhe), gewählt mit `tools/snowgrid_punkte.php` (Action „SNOWGRID-Punkte suchen“: Raster um den Vorhersagepunkt, Höhe aus dem Copernicus-DEM über Open-Meteo, ±100 m, nächster Punkt). Die Zelle hat 1 km, ihre mittlere Höhe weicht von der Punkthöhe ab. Nassfeld: der Vorhersagepunkt liegt südlich der Grenze, die Punkte sind auf der Kärntner Seite. Wird 100 h nach dem Stand nicht mehr gezeigt.
- **GeoSphere Austria** (`geosphere`, seit 9.11.2026 eingebaut): Messnetz TAWES, Parameter `SCHNEE`, CC BY 4.0. Ein Abruf der Zeitreihe der letzten 26 h für alle Stationen (`/v1/station/historical/tawes-v1-10min?parameters=SCHNEE&station_ids=…&start=…&end=…`); angezeigt wird der letzte vorhandene Wert, die Änderung gegen den Wert rund 24 h davor. Namen und Höhen stehen im Katalog (`messnetze.geosphere.stationen`, aus den Metadaten vom 9.11.2026, 288 Stationen). Gewählt am 9.11.2026 mit `tools/stationen_suchen.php` (Action „Stationen suchen“, von Hand; listet je Region alle Stationen im Umkreis, die gerade eine Schneehöhe melden): Allgäu Mittelberg, Warth, Tannheim; Ötztal zusätzlich Pitztaler Gletscher; Gastein/Rauris Sonnblick, Mallnitz; Obertauern Katschberg, Kölnbreinsperre; Lungau Kölnbreinsperre, Katschberg, St. Michael; Saalbach Saalbach, Hahnenkamm; Nassfeld nur Hermagor (Tal, 17 km); Sölktäler Dachstein-Gletscher, Ramsau. TAWES misst vor allem in Tälern; über 1.900 m nur Sonnblick, Pitztaler Gletscher, Dachstein, Kölnbreinsperre. Ohne Schneepegel: u. a. Kolm-Saigurn, Bad Gastein, Obertauern, Schmittenhöhe, Villacher Alpe, Gröbming. Hochkönig und Ahrntal ohne Station im Umkreis von 25 km. Antwortformat aus der API-Doku geschätzt.
- **MeteoSchweiz** (`meteoswiss`, seit 9.11.2026 eingebaut): SwissMetNet, eine CSV je Station (`…/ogd-smn_<kürzel>_t_now.csv`, seit gestern 12 UTC), Spalte `htoauts0`. Oberengadin: nur Samedan meldet eine Schneehöhe (Segl-Maria, Bernina nicht).
- **SLF IMIS** (`slf-imis`, seit 23.11.2026 eingebaut): Freigabe per Mail des SLF vom 23.11.2026 (Vorgang DATA-2406): Die Nutzung ist „in diesem Umfang ohne Weiteres möglich“. Die Einschränkung in den Nutzungsbedingungen meint laut SLF nur, dass die Schnittstellen nicht für Abfragen direkt von den Geräten der Besucher gebaut sind; ein Abruf ein- bis zweimal täglich über den eigenen Server mit Zwischenspeicher ist der vorgesehene Weg.
  - **Auflagen:** `HN_1D` als Modellwert kennzeichnen; Quellenangabe „WSL-Institut für Schnee- und Lawinenforschung SLF“ mit Link auf www.slf.ch. Umgesetzt: in der Zeile „Schneehöhe gemessen“ je Station „· Neuschnee 6 cm (Modell SNOWPACK)“ (Tooltip: vom SLF gerechnet, kein Messwert), die Quelle als eigener Link „WSL-Institut für Schnee- und Lawinenforschung SLF ↗“ auf www.slf.ch (seitdem bekommt jedes Messnetz in dieser Zeile seinen eigenen Link, vorher nur das erste), im Fuß und im Impressum mit Hinweis auf SNOWPACK.
  - **Abruf:** `https://measurement-api.slf.ch/public/api/imis/daily-snow?period_in_days=3` (Endpunkt laut SLF), ein Abruf für alle Stationen. Antwort am 23.11.2026 gesehen: JSON-Liste `[{station_code, measure_date: "2026-11-23T00:00:00", HS, HN_1D}]`, je Station ein Eintrag je Tag, Datum 0 UTC ohne Zeitzone (laut OpenAPI UTC), 132 Stationen. `slf_imis_lesen()` nimmt den neuesten Tag mit `HS`, die Änderung zum Vortag aus `HS` und `HN_1D` dieses Tags.
  - **Nur ein- bis zweimal am Tag, nur vom Server:** Katalogfeld `abruf_stunden_utc: [6, 16]`. Die Action holt solche Netze nicht (`stationen_action()` im Sammler); `server_abruf()` holt sie je Zeitfenster ab 6 und 16 UTC höchstens einmal erfolgreich, nach einem Fehlversuch frühestens 2 Stunden später (`stationen_netz_faellig()`, Stand in `.state/server_abruf.json` unter `netze`). Der Stand bleibt in `stationen/server.ndjson`, bis der nächste Abruf gelingt.
  - **Anzeige:** Tageswert, im Tooltip „Tageswert vom Mo 23.11.“; Änderung als „(Vortag +5)“. Mit Datum erst nach 36 Stunden (`TAGESWERT_ALT_STUNDEN`), nach 72 h nicht mehr. Kommt nur IMIS, heißt der Kopf „Schneehöhe gemessen Tageswert Mo 23.11.“.
  - **Stationen Oberengadin** (Schneestationen, `type` `SNOW_FLAT`, Lage aus `/public/api/imis/stations` vom 23.11.2026): BER3 Puoz Bass 2.625 m (5 km östlich des Vorhersagepunkts, nahe der Tourhöhe 2.600 m), LAG2 Tscheppa 2.730 m (Julier/Corvatsch-Seite), BEV2 Valetta 2.512 m (Bever); dazu weiter Samedan (MeteoSchweiz, Tal). Nicht gewählt: LAG3 Materdell 2.300 m, BER2 Motta Bianca 2.447 m (Bernina). Werte am 23.11.2026: 14, 30, 17 cm, `HN_1D` 4,0, 24,4, 4,5 cm.
  - **Weitere Regionen** wären möglich (z. B. Livigno: nächste IMIS-Station BER2 Motta Bianca, rund 15 km), noch nicht eingetragen.
- **Werdenfels:** Tiroler Stationen jenseits der Grenze (Hohe Munde, Puitegg, Mieminger Gebirge).
- **Weitere Quellen** (recherchiert 9.11.2026, noch nicht eingebaut):
  - **Österreich, alle Länder (eingebaut, siehe oben):** GeoSphere Austria, Messnetz TAWES (rund 270 Stationen), `https://dataset.api.hub.geosphere.at/v1/station/current/tawes-v1-10min?parameters=SCHNEE&station_ids=…`, Parameter `SCHNEE` (Schneehöhe cm, 10-Minuten-Rohdaten), CC BY 4.0. Laut einem fremden Projekt (GitHub MeteoMartini/MID, PR 513) waren die neuesten Werte bei einer Abfrage oft leer; also den letzten Wert der letzten Stunden nehmen. Welche Stationen in den Regionen liegen, steht in `…/tawes-v1-10min/metadata` (von hier nicht abrufbar).
  - **Österreich flächig (eingebaut, siehe oben):** GeoSphere SNOWGRID-CL, Schneehöhe und Wasserwert auf 1 km, täglich (Stand bis gestern), CC BY 4.0. Ein Modell mit Messungen, kein Messwert.
  - **Schweiz (eingebaut, siehe oben):** MeteoSwiss SwissMetNet (rund 260 Stationen), Parameter `htoauts0` (Schneehöhe automatisch, 10 Minuten), Open Data mit Quellenangabe „MeteoSwiss“; Stationsliste `data.geo.admin.ch/ch.meteoschweiz.ogd-smn/ogd-smn_meta_stations.csv`. Für das Oberengadin vermutlich Samedan und Segl-Maria (ungeprüft).
  - **Bayern:** Gewässerkundlicher Dienst Bayern (LfU), Rubrik Schnee, Einzel- und Tageswerte, CC BY 4.0 (z. B. Schneibsteinhaus); DWD Open Data täglich `SHK_TAG` (Zugspitze, Garmisch, Oberstdorf), einmal am Tag.
  - **Südtirol (eingebaut, siehe oben):** Meteo-Webservices des Landeswetterdiensts, Sensor `HS`, Datensatz „Misure meteo e idrografiche“ auf data.civis.bz.it unter CC0.
  - **LWD Salzburg, Kärnten, Steiermark:** eigene Stationsnetze auf ihren Seiten, aber keine offene Schnittstelle gefunden; anfragen wie bei der Lawinenlage.
- **Nebenbei:** Die Stationen nennen die EAWS-Mikroregion; daraus ließen sich die `eaws`-IDs der Tiroler Regionen eintragen (z. B. Stubai AT-07-22, Gurgl AT-07-21, Tux AT-07-15).

## Webcams (seit 12.11.2026)

- Unter der Zeile mit den Messstationen (nur im ersten Zeitraum, heute bis übermorgen, und auf der Stundenseite für heute) steht je Messstation die **nächste Webcam**, nur als Link auf ihre Seite, kein Bild: „an der Station …“ unter 0,5 km, sonst „x km von …“ (Luftlinie). Teilen sich Stationen eine Webcam, steht sie einmal, bei der nächsten Station. SNOWGRID-Punkte bekommen keine Webcam. Regionen ohne Messstation (oder ohne Webcam an ihren Stationen) zeigen die Webcam der Region („rund x km vom Tourengebiet“, ohne km „im Gebiet“).
- Katalog: `webcams.stationen` (`"netz:id"` → name, url, titel, km, hoehe) und `webcams.regionen` in `daten/schneeregionen.json`; geprüft in `webcams_pruefen()`.
- Ausgewählt mit `tools/webcams_suchen.php` (Action „Webcams suchen“): Liste von foto-webcam.eu (`/webcam/include/metadata.php`, am 12.11.2026 384 Kameras mit Lage; `list.php` lieferte nichts), Lage der Stationen aus den Messnetzen, höchstens 25 km. Von Hand ergänzt: Samedan → feratel Diavolezza (km geschätzt), Livigno → Webcam-Seite Carosello 3000.
- Grenzen: Luftlinie, nicht Sichtbarkeit. Einige Webcams liegen hinter einem Kamm oder tief im Tal (z. B. Erfurter Hütte → Kaltenbach im Zillertal, 19,5 km; Weißsee → Langtaufers, 6,6 km). Die Entfernung steht deshalb immer dabei.

## Deine Regionen (seit 13.11.2026)

Wunsch eines Nutzers: eigene Berge festlegen. Umgesetzt als Favoriten aus dem Katalog, ohne eigene Punkte.

- Stern ☆/★ hinter dem Namen jeder Region; der Browser merkt sich die ids (`wohinfahrma_fav_schnee`, localStorage). Die Seite merkt sich sonst weiter keine Auswahl.
- Mit mindestens einem Stern steht über dem Zeitraum „★ Nur deine Regionen (n)“; der Link setzt `fav=id,id,…`. Dann zeigt die Seite nur diese Regionen, **ohne Umkreis** (Auswahl Umkreis und Kreis auf der Karte fallen weg), Karte und Männchen ebenfalls. Unbekannte ids fallen weg. „Alle Regionen“ führt zurück. Ein Lesezeichen mit `fav=` funktioniert auch auf einem anderen Gerät.
- Kein Cookie; Datenschutz Abschnitt 5 ergänzt (ids in der Adresse, damit in den Logfiles).
- Gemeinsamer Code mit dem Wind-Modus (seit 13.11.2026 dort ebenfalls, siehe README) in `lib/favoriten.php`. Ändern sich die Sterne, während „Nur deine Regionen“ aktiv ist, erscheint „Auswahl aktualisieren“.
- Nicht gebaut: eigene Punkte mit Koordinaten (bräuchten Tourhöhe, EAWS-Mikroregion, Fahrzeit und einen Platz im Sammler).

## Pulvertag (eine Regel für alle)

Seit 9.11.2026 keine Sportarten mehr. Vorher gab es Freeride (Neuschnee 72 h ≥ 15 cm, Bewölkung ≤ 40 %, Wind am Kamm ≤ 30 km/h) und Skitour (Schneehöhe im Modell ≥ 30 cm, Bewölkung ≤ 50 %, Wind am Kamm ≤ 40 km/h). Beide Schwellensätze waren ohne Quelle gesetzt; die Skitour-Regel hing an der Modell-Schneehöhe, dem unsichersten Wert. Der Unterschied war nur eine Gewichtung derselben Daten.

| Regel (`SCHNEE_REGEL`, Startwerte ohne Quelle) | Wert |
|---|---|
| Neuschnee 72 h bis 8 Uhr | ab 10 cm (dieselbe Grenze wie das mittlere Blau) |
| Bewölkung 8–15 Uhr | bis 60 % = höchstens „teils sonnig“, also wie das Symbol ⛅ (`SCHNEE_WOLKIG`) |

- **Schneehöhe** und **Wind am Kamm** schließen nichts aus. Die Schneehöhe steht in Kachel und Stundenseite (Modell) und darunter die Messstationen; ob es für eine Tour reicht, beurteilt man selbst.
- **Wind am Kamm** ab 50 km/h in 700 hPa (`SCHNEE_KAMM_HINWEIS`, Startwert ohne Quelle): 💨 in der Kachel und auf der Stundenseite, „viel Wind am Kamm“ in Details und Teilen-Text.
- Der Parameter `sport=` in alten Links wird ignoriert.

## Bewertung

Je Region und Tag:

- **Neuschnee je Tag** (angezeigt, seit 9.11.2026): Summe der 24 h bis 8 Uhr Ortszeit, wie die Messung am Morgen. Die Tage lassen sich addieren (vorher zeigte jede Kachel die 72 h; wer addierte, zählte denselben Schnee bis zu dreimal). Fehlen mehr als 4 der 24 Stunden, ist er unbekannt.
- **Neuschnee 72 h** (für die Regel Pulvertag, damit der schöne Tag nach dem Schneefall zählt): Summe der letzten 72 h bis 8 Uhr Ortszeit. Je Stunde zählt der Niederschlag als Schnee (1 mm = 0,7 cm, wie Open-Meteo), wenn die Schneefallgrenze unter der Tourhöhe liegt. Schneefallgrenze = `snowfall_height`, sonst Nullgradgrenze − 300 m, sonst Temperatur auf Tourhöhe ≤ 1 °C. Ohne Niederschlag zählt `snowfall`. Fehlen mehr als 12 der 72 Stunden, ist der Neuschnee unbekannt.
- **Wetter am Tag** (8–15 Uhr): mittlere Bewölkung, Wind in 700 hPa (km/h), höchste Nullgradgrenze, Neuschnee am Tag, Böen im Tal.
- **Schneehöhe:** Modellwert `snow_depth` um 8 Uhr, nur noch als Rückfall. Seit 28.11.2026 (Wunsch Tobias: Kachel zeigte 35 cm Modell, darunter 52 cm gemessen, und die Modellhöhe sprang ohne Schneefall 35 → 34 → 24 cm, vermutlich weil ICON-D2 nur rund zwei Tage rechnet und dann im Mittel fehlt; nicht an Rohdaten geprüft) zeigen Kachel und Stundenseite `schnee_hs_tage()`: heute die beste Angabe wie bei der Priorität Schneehöhe (gemessen ohne „≈“, sonst „≈“ SNOWGRID oder Modell), danach „≈“ diese Höhe plus der Neuschnee je Tag (24 h bis 8 Uhr) seit dem Tag der Angabe (SNOWGRID: Stand gestern, also ab heute), ohne Setzen und Schmelzen, also eher zu hoch. Hinweis oben auf der Seite („Höhe: …“), im Tooltip und unter „Wie wird gerechnet?“. Fehlt der Neuschnee eines Tags dazwischen: „?“.
- **Temperatur** (seit 13.11.2026, Kachel „Temp −9 / −2°“, Stundenseite „Nacht / Tag“): `temperature_2m` auf Tourhöhe (Modellmittel), tiefste der Nacht davor (18 Uhr am Vortag bis 8 Uhr, `SCHNEE_NACHT_AB`) und höchste im Tagesfenster. Nur angezeigt, keine Regel. Vor allem fürs Frühjahr: Gefriert es in der Nacht, trägt der Firn am Morgen; wie warm es am Tag wird, sagt, wann er aufweicht. Der Talort kann deutlich wärmer sein (oder bei Inversion kälter); gezeigt wird bewusst nur die Tourhöhe.
- **Firn** (seit 13.11.2026, nur März bis Juni, `schnee_firn()`): „Firn“ in der Kachel und ein Satz auf der Stundenseite, wenn es auf Tourhöhe nachts auf höchstens −1° abkühlt, am Tag mindestens 1° erreicht, der Tag höchstens teils sonnig ist und kein frischer Pulver liegt (Neuschnee 72 h unter 10 cm). „kein Frost“, wenn die Nacht über 0° bleibt (Schnee friert nicht durch). Nur Hinweis, ändert weder Farbe noch Platz. Startwerte ohne Quelle.
- **Kennzahlen der Stundenseite** (seit 13.11.2026) nach Bedeutung gruppiert und gefärbt: Schnee (blau), Temperatur und Nullgrad (orange), Himmel (gelb), Wind (türkis).
- **Spanne:** Neuschnee je Tag in den 51 Läufen des ECMWF-Ensembles, 10. bis 90. Perzentil (Kachel „14–22 cm“, Stundenseite mit Mitte). Bis 9.11.2026 stand dort eine Chance in Prozent (Anteil der Läufe, an denen der Tag passt). Abgeschafft auf Wunsch: Sie fasste mehrere Schwellen zusammen, sagte nicht, was fehlt, und 14 cm bei Sonne zählten als 0 %. Intern wird sie noch gerechnet (`ens.chance`), aber nirgends gezeigt.
- **Farbe** (`schnee_klasse()`): kräftiges Blau = Pulvertag nach Modellmittel; sonst nach dem Neuschnee des Tages, ab 10 cm und ab 3 cm heller.
- **Heute** nach 13:30 Uhr Ortszeit „vorbei“ (weniger als 2 Stunden Fenster), wie im Wind-Modus.
- **Pulver** je Tag: Neuschnee 72 h, wenn der Tag ein Pulvertag ist, sonst 0.
- **Rangliste** (seit 9.11.2026): bester Pulvertag im Zeitraum (`pulver_max`), dann Neuschnee im Zeitraum (Summe je Tag), dann näher. 30 cm bei Sonne vor 12 cm bei Sonne, beide vor 40 cm im Nebel. Vorher zählte die Anzahl passender Tage. Ein einzelner Tag: Pulver, dann Neuschnee 72 h, dann 24 h. Die Karte (Rang der Punkte, Ziel beim Antippen) und die Stundenseite (Tag ohne Auswahl) nehmen ebenfalls den besten Pulvertag.
- **Priorität** (seit 10.11.2026, Parameter `prio`, `SCHNEE_PRIOS`): `pulver` = Rangliste wie oben (Standard). `neu` = Neuschnee in Stufen (`SCHNEE_NEU_STUFEN`: ab 5, 15, 30 cm), innerhalb einer Stufe die Sonne (alle Tage: Zahl der schönen Tage; ein Tag: sonnig vor teils sonnig vor bewölkt), dann die cm. Stufen, weil sonst bei 17 gegen 18 cm fast immer nur der erste Wert entschiede. `hs` = Schneehöhe (seit 24.11.2026, Wunsch Tobias: im November lag fast nirgends genug Schnee, Neuschnee allein sagt nicht, wo eine Grundlage liegt), siehe „Schneehöhe heute“. `km` = Fahrzeit. Die Lawinenstufe geht in keine Priorität ein.
- **Schneehöhe heute** (seit 24.11.2026, `schnee_hs_heute()`, nur für die Priorität `hs`): je Region die beste vorhandene Angabe für heute, in dieser Reihenfolge: (1) **gemessen**, Median der Messstationen auf Tourhöhe ± 500 m (`SCHNEE_HS_BAND`, Startwert ohne Quelle; Tal- und Gipfelstationen wie Hermagor 562 m oder Sonnblick 3.109 m zählen nicht, Stationen ohne Höhe zählen mit); (2) **SNOWGRID**, der Modellpunkt nahe der Tourhöhe (nur Österreich); (3) **Open-Meteo** `snow_depth` heute 8 Uhr (im Gebirge oft deutlich zu niedrig, Abgleich 11.11.2026). Median statt Höchstwert, damit Gletscherstationen nicht entscheiden. Sortiert wird nach diesem Wert, dann nach dem Neuschnee im Zeitraum bzw. am gewählten Tag, dann näher; Regionen ohne Angabe ans Ende. Die Schneehöhe gilt für heute, auch bei einem späteren Tag; was bis dahin fällt, entscheidet erst danach (bewusst einfach, ohne Setzung zu schätzen). Bei Priorität Schneehöhe steht über den Kacheln „Schneehöhe heute: 45 cm · gemessen, Median von 3 Stationen auf 1.950–2.450 m“ (bzw. „≈ … · Modell SNOWGRID …, Stand …“ oder „≈ … · nur Modell (Open-Meteo) …“), in der Tabelle hinter der Fahrzeit. Grenzen: Die Quellen sind gemischt, Regionen nur mit Open-Meteo (derzeit Berchtesgaden, Livigno, Regionen ohne Station nahe der Tourhöhe außerhalb Österreichs) landen eher zu weit hinten; Stationen liegen teils nicht genau im Tourengebiet.

Abgerufen wird auf **Tourhöhe** (`elevation` je Ort) und mit `past_days=3`. Die Tourhöhe ist die Bezugshöhe für alle Schneewerte und Temperaturen, etwa der obere Teil typischer Touren, nicht der Startpunkt. Seit 19.11.2026 steht in Kachel und Stundenseite deshalb „Werte auf 1.500 m“ statt „Tour ab 1.500 m“ (Hinweis Tobias: bei Lenggries, Spitzing und Achensee las es sich, als ginge die Tour erst dort los). Modelle: `icon_d2,icon_eu,ecmwf_ifs,gfs_seamless` (`schnee_modelle` in `config.php` nur für den Cronjob).

## Lawinenlage

Warndienste stehen im Katalog unter `lawinendienste`:

| Feld | Bedeutung |
|---|---|
| `abruf` | URL, `{datum}` = Tag, für den der Bericht gilt; ohne `{datum}` gilt der eine Bericht für heute und morgen (SLF) |
| `format` | `json` oder `xml` |
| `praefixe` | Mikroregionen dieses Diensts (Anfang der regionID) |
| `freigegeben` | Präfixe, die gezeigt werden dürfen. Der Sammler ruft nur Dienste mit Freigabe ab und speichert nur freigegebene Mikroregionen. Ohne Freigabe zeigt die Seite einen Link zum Bericht |
| `name`, `kurz`, `url_bericht`, `lizenz` | Anzeige und Quellenangabe |

Je Region: `warndienst`, `eaws` (Präfixe der regionID) und/oder `eaws_namen` (Teil des Namens im Bericht, nur wenn `eaws` leer ist; dann steht „Zuordnung über den Namen“ dabei). Bei mehreren Mikroregionen gilt die höchste Stufe. Gezeigt wird der Bericht, der um 12 Uhr Ortszeit des Tages gilt, aus der neuesten Ausgabe; für heute ab Mittag der Bericht, der jetzt gilt (seit 10.11.2026; vorher stand nach 17 Uhr unter „heute“ noch der abgelaufene Bericht). Seit 30.11.2026 (Hinweis Tobias): Ist der Bericht von heute abgelaufen (meist 17 Uhr) und der neue noch nicht abgerufen (der Server holt etwa halbstündlich; die Euregio-Datei für morgen kam am 30.11.2026 erst nach dem Abruf um 17:00), steht für heute weiter der Bericht von 12 Uhr, gekennzeichnet: Abzeichen gestrichelt umrandet, Tooltip und Text „galt bis heute 17:00, der neue Bericht ist noch nicht abgerufen“. Vorher stand in dieser Lücke „Heute kein Bericht, Morgen kein Bericht“, und die Tendenz für morgen fehlte ebenfalls.

Der Sammler holt je Dienst heute und morgen. HTTP 404 heißt „noch kein Bericht“ (morgen vor 17 Uhr, außerhalb der Saison) und ist kein Fehler. Gespeichert wird eine Zeile je Dienst: `{"ts", "source": "lawine", "ok", "dienst", "tage": {datum: [berichte]|null}}`.

### Abruf auf dem Server (seit 13.11.2026)

**Warum:** Der Zeitplan der GitHub Action startete im November 2026 drei bis acht Stunden zu spät (geplant 5:25 UTC, gelaufen 13:38–13:53; geplant 17:25, gelaufen 22:26–23:33) oder gar nicht. Am 13.11.2026 stand um 14 Uhr noch der Bericht vom Vorabend in der App. Für den Lagebericht ist das zu lang. Der Anstoß der Action durch ammerseewind.de (seit 11.11.2026, `workflow_dispatch`) macht die drei Läufe pünktlich, ein Update des Warndiensts zwischen den Läufen käme aber trotzdem erst beim nächsten Lauf.

**Wie:** `lawine_holen.php` (POST, `schluessel` = `abruf_schluessel` aus `config.php`, mindestens 20 Zeichen; sonst 404) ruft `server_abruf()` auf. `melden.php` auf ammerseewind.de (Cronjob alle 10 Minuten) stößt es an, sobald eine neue halbe Stunde angefangen hat (`wohinfahrma_lawine_holen()` in `export_wohinfahrma.php`, Schlüssel dort `wohinfahrma_abruf_schluessel`). Kein zweiter Cronjob nötig.

- **Was:** alle freigegebenen Warndienste (wie der Sammler, heute und morgen), höchstens alle 20 Minuten; die Messstationen höchstens alle 50 Minuten. Zusammen laut Log vom 13.11.2026 wenige Sekunden. Kein Open-Meteo, also kein Kontingent. SLF IMIS nur im Zeitfenster ab 6 und 16 UTC (seit 23.11.2026, Wunsch des SLF). Seit 23.11.2026 außerdem die Gardasee-Vorhersage von Marco Schanda (siehe README, „Fremde Prognosen“).
- **Wohin:** je Quelle eine kleine Datei `lawine/server.ndjson` und `stationen/server.ndjson`, atomar ersetzt: je Dienst bzw. Netz die letzte gute Zeile und, falls danach ein Versuch scheiterte, die Fehlerzeile. Die Datei wächst nicht; die Seite liest nicht Dutzende Abrufe ein. Verlauf gibt es weiter in den Dateien der Action.
- **Lesen:** `lawine_laden()` und `stationen_laden()` nehmen je Dienst bzw. Netz die Zeile mit dem neuesten `ts`, egal aus welcher Datei. Vorher galt die Reihenfolge der Dateinamen, und `2026-11-13_1310.ndjson.gz` sortiert hinter `server.ndjson` bzw. einer Tagesdatei.
- **Im Seitenaufruf nicht lange warten:** eine Wiederholung nach 5 s statt zwei nach 15 s, Zeitlimit 10 s je Abruf, nach 100 s kein weiterer Dienst und kein weiteres Netz (gilt als Fehlversuch). Zwei Anstöße gleichzeitig: der zweite bekommt 409.
- **Hinweis „nicht aktualisiert“:** Ist `lawine/server.ndjson` jünger als 3 Tage (Server-Abruf eingerichtet), erscheint er schon nach 2 statt 13 Stunden (`LAWINE_ALT_STUNDEN_SERVER`). Fällt der Server-Abruf aus, merkt man es also bald. Liegt er länger als 3 Tage still, gilt wieder die Frist für die Action.
- **Anzeige:** Seit 13.11.2026 steht bei der Lawinenlage hinter Ausgabe und Gültigkeit „abgerufen heute 17:30“ (letzter guter Abruf beim Dienst, `lawine_gueltig_text()`). Springt die Zeit etwa halbstündlich weiter, läuft der Abruf auf dem Server.
- **Einrichten:** Schlüssel erzeugen (`php -r 'echo bin2hex(random_bytes(20)), "\n";'`), in die `config.php` von Wohinfahrma als `abruf_schluessel` und in die von ammerseewind.de als `wohinfahrma_abruf_schluessel`. Ohne Schlüssel bleibt alles wie vorher.

### Hinweise des LWD Bayern zur Weiterverarbeitung (seit 10.11.2026)

Freigabe per Mail der Lawinenwarnzentrale Bayern (10.11.2026): Einbindung über die CAAML-Dateien, Hinweise auf `lawinenwarndienst.bayern.de/presse/` beachten. Messdaten nur von der Website; eine Datenschnittstelle ist angekündigt. Umgesetzt für alle Dienste, nicht nur Bayern:

| Hinweis | Umsetzung |
|---|---|
| Quellenangabe mit Link auf den aktuellen Bericht | Link bei jeder Region und auf der Stundenseite, voller Name im Fuß und im Impressum |
| Ausgabe- und Gültigkeitszeit, aktuellster Datensatz | „ausgegeben heute 17:00, gültig bis morgen 17:00“ (`lawine_gueltig_text()`); nur gültige Berichte, heute ab Mittag der jetzt gültige |
| Vollständig, korrekt, eindeutig | Stufen nach Tageszeit beide („vormittags …; nachmittags …“), Höhengrenzen, seit 4.12.2026 Hangrichtungen der Stufe („3 erheblich über 1.800 m an NO, O, SO, sonst 2 mäßig“; neu beim LWD Bayern ab der Saison 2026/27, CAAML `aspects` in `dangerRatings`; eine Stufe mit Hangrichtung gilt nicht als mehrdeutig), Probleme je Tageszeit (`lawine_probleme_liste()`). Mehrere Stufen ohne Höhengrenze (in der Trentiner Datei vom 17.4.2026 gesehen: zwei Ganztagsstufen ohne `elevation`) werden nicht geraten; der Text sagt „wo welche Stufe gilt, fehlt in den Daten; siehe Bericht“ (`lawine_mehrdeutig()`), das Abzeichen zeigt die höhere |
| Bearbeitungen kennzeichnen, eigene Bewertungen trennen | „Auszug aus dem Lagebericht (Quelle: …): nur Gefahrenstufe und Lawinenprobleme, ohne die Texte; von Wohinfahrma gekürzt und aufbereitet“ (`lawine_auszug_text()`), mehrere Teilgebiete benannt; Warndreieck-Texte beginnen mit „Hinweis von Wohinfahrma:“ und stehen nach den Angaben des Warndiensts |
| Angemessen abrufen | drei Läufe am Tag (6:25, 8:40, 18:25 Uhr im Winter), je Dienst zwei Dateien |
| Ausfälle deutlich anzeigen | `lawine_stoerung()`: letzter Abruf fehlgeschlagen, letzter guter Abruf älter als 13 h (mit Abruf auf dem Server: 2 h) oder gar keine Daten: Hinweis oben, bei der Region („Abruf gestört“, Block aufgeklappt) und auf der Stundenseite, mit Stand |
| Haftung, Eigenverantwortung | `LAWINE_HAFTUNG` (siehe oben) |

Echte Berichte prüft die Action „Lagebericht prüfen“ (`tools/lawine_pruefen.php`, bei Änderungen am Parser oder Katalog und von Hand): seit 28.11.2026 heute und morgen für alle freigegebenen Dienste, das SLF einmal (aktueller Bericht), dazu der 27.3.2026 als Archivtag (nur avalanche.report hält ältere Dateien vor, static.lawinen-warnung.eu nicht mehr; vorher war der Check deshalb dauerhaft rot). 404 ist nur bei ausdrücklich angegebenen vergangenen Tagen ein Fehler. Zeigt je Berichtsteil auch die Tendenz mit Rohdaten. Testdatei `tests/lawine_bayern_2026-04-17.xml` nach dem Aufbau der echten Datei vom 17.4.2026 (Tageszeiten, Nassschnee).

### Freigabe am 8.11.2026

| Dienst | Abruf | Lizenz | Freigegeben |
|---|---|---|---|
| SLF | `aws.slf.ch/api/bulletin/caaml/de/json` (laut API-Seite: gerade gültiger Bericht, CAAML v6) | CC BY 4.0, Quellenangabe mit Link | `CH-` |
| Euregio | `static.avalanche.report/bulletins/{datum}/{datum}_EUREGIO_de_CAAMLv6.json` (laut Euregio der richtige und dauerhafte Abrufweg, siehe lawinen.report/more/open-data) | CC BY 4.0 (Tirol laut Mail der Euregio; Südtirol, Trentino laut Open-Data-Portalen) | `AT-07` (seit 16.11.2026), `IT-32-BZ`, `IT-32-TN` |
| Bayern | seit 4.12.2026 EAWS-Sammlung `static.avalanche.report/eaws_bulletins/{datum}/{datum}-DE-BY.json` (JSON, Texte englisch; am 4.12.2026 per Action geprüft, 10 Mikroregionen `DE-BY`). Vorher `static.lawinen-warnung.eu/bulletins/{datum}/{datum}_DE-BY_de_CAAMLv6.xml`: Die Adresse leitet seit der Saison 2026/27 auf `static.at-08.lawinen-warnung.eu` um, dort liegt nur Vorarlberg; 404, die App zeigte deshalb ab dem ersten Bericht (3.12.2026, 17 Uhr) „kein Bericht“ (Hinweis Tobias, 4.12.2026) | Weiterverarbeitung erlaubt (Mail 10.11.2026), Hinweise siehe oben | `DE-BY` (seit 10.11.2026) |
| Salzburg | seit 4.12.2026 EAWS-Sammlung `static.avalanche.report/eaws_bulletins/{datum}/{datum}-AT-05.json` (am 4.12.2026 geprüft, 21 Mikroregionen `AT-05`; die GEOSPHERE-Datei gibt es seit der Saison 2026/27 nicht mehr). Vom 16.11. bis 4.12.2026 `static.lawinen-warnung.eu/bulletins/{datum}/{datum}_GEOSPHERE_de_CAAMLv6.json` (gemeinsame Datei mehrerer Länder, gespeichert wurde nur `AT-05`; am 16.11.2026 mit den Dateien vom 27.3. und 17.4.2026 geprüft, alle Salzburger Mikroregionen mit Stufe) | Verwertung privat und kommerziell erlaubt (Mail LWD Salzburg), Lizenz soll bis Saisonstart auf der Website stehen | `AT-05` (seit 16.11.2026) |
| Kärnten | seit 16.11.2026 `static.avalanche.report/bulletins/{datum}/{datum}_AT-02_de_CAAMLv6.json` (Kärnten arbeitet auf avalanche.report; am 16.11.2026 mit den Dateien vom 27.3. und 17.4.2026 geprüft, Nassfeld `AT-02-15-02` enthalten) | CC BY 4.0 (Mail der Euregio; LWD Kärnten verweist auf lawinenwarndienst.ktn.gv.at/info/opendata) | `AT-02` (seit 16.11.2026) |
| Lombardei (Livigno) | EAWS-Sammlung `static.avalanche.report/eaws_bulletins/{datum}/{datum}-IT-25.json`; am 16.11.2026 mit den Dateien vom 27.3. und 17.4.2026 fehlerfrei gelesen, dort aber nur `IT-25-SO-01` bis `-04`, nie `IT-25-SO-LI`: Livigno bekommt so vermutlich keine Stufe (offen, siehe Nächste Schritte) | Open Data über AINEVA (bollettini.aineva.it/more/open-data, Lizenztext von hier nicht abrufbar); Quelle Centro Regionale Neve e Valanghe di ARPA Lombardia nennen (Mail ARPA Lombardia) | `IT-25` (seit 16.11.2026) |
| Vorarlberg (Kleinwalsertal) | seit 4.12.2026 eigene Datei `static.at-08.lawinen-warnung.eu/bulletins/{datum}/{datum}_AT-08_de_CAAMLv6.json` (am 4.12.2026 im Verzeichnis gesehen, 9 Mikroregionen `AT-08`). Vom 17.11. bis 4.12.2026 dieselbe GEOSPHERE-Datei wie Salzburg, gespeichert nur `AT-08`; am 17.11.2026 mit den Dateien vom 27.3. und 17.4.2026 geprüft, `AT-08-02` (Kleinwalsertal) enthalten | frei nutzbar, Bedingungen laut vorarlberg.at/impressum (Mail LWD Vorarlberg, 17.11.2026), Auflagen siehe unten | `AT-08` (seit 17.11.2026) |
| Steiermark (seit 9.11.2026) | `static.avalanche.report/eaws_bulletins/{datum}/{datum}-AT-06.json`, EAWS-Sammlung | offen (angefragt 14.11.2026) | – |

LWD Tirol hat über die Euregio geantwortet (eingegangen bis 16.11.2026): Tiroler und Kärntner Berichte CC BY 4.0, Abrufweg static.avalanche.report, Ausgabe täglich 17 Uhr, Aktualisierungen jederzeit, Abruf nach Fair-use-Prinzip. `AT-07` seit 16.11.2026 freigegeben. LWD Bayern hat am 10.11.2026 geantwortet (siehe oben). Beim SLF im Verteiler „Avalanche Bulletin“ angemeldet (info@dablank.de, bestätigt am 9.11.2026, Vorgang DATA-2406). Im selben Vorgang am 10.11.2026 angefragt, ob die IMIS-Schneehöhen (Oberengadin, ein- bis zweimal am Tag über `measurement-api.slf.ch`, mit Quellenangabe) angezeigt werden dürfen; Antwort am 23.11.2026: ja, mit Auflagen, seit 23.11.2026 eingebaut (siehe Messstationen, „SLF IMIS“).

Weder Österreich noch Italien hat einen gemeinsamen Warndienst, der Freigaben erteilt: Zuständig ist je Bundesland bzw. Region der eigene Dienst. lawinen.at und das gemeinsame Ausgabetool von Salzburg, Kärnten, Steiermark, Ober- und Niederösterreich bündeln nur die Anzeige; in Italien koordiniert AINEVA, den Bericht gibt aber jede Region heraus (Südtirol und Trentino über die Euregio). Eine Freigabe gilt deshalb nur für den Dienst, der sie gibt.

### Auflagen des LWD Vorarlberg (17.11.2026)

Laut Mail „gleichermaßen wie mit den Nachbarwarndiensten“, deckt sich mit den Hinweisen des LWD Bayern (oben):

| Auflage | Umsetzung |
|---|---|
| Quellenangabe „Lawinenwarndienst Vorarlberg“ mit anklickbarem Link | Name und Link `www.vorarlberg.at/lawine` bei der Region, auf der Stundenseite, im Impressum |
| Veröffentlichung und Gültigkeitsende aus `validTime` | `lawine_gueltig_text()` |
| Abgelaufene Daten nicht als aktuell; ausbleibende Aktualisierung kennzeichnen | Abgelaufene Berichte werden nicht gezeigt; `lawine_stoerung()` meldet Fehlabruf oder Stand älter als 13 h |
| Amtliche Stufe unverändert in offiziellen Farben, nicht mit eigenen Kennzahlen vermischt | EAWS-Farben, eigenes Abzeichen, geht in keine Bewertung ein; Warndreieck als „Hinweis von Wohinfahrma“ getrennt |
| Hinweis, dass die App weder Bericht noch eigene Beurteilung ersetzt | `LAWINE_HAFTUNG` |

### Kontakte der Warndienste (Stand 23.11.2026)

| Dienst | Adresse | Quelle der Adresse | Anfrage |
|---|---|---|---|
| LWD Tirol (`AT-07`) | lawine@tirol.gv.at | – | 8.11.2026; Antwort der Euregio bis 16.11.2026: CC BY 4.0, freigegeben (Erinnerung damit hinfällig) |
| LWD Bayern (`DE-BY`) | – | – | freigegeben 10.11.2026 |
| SLF (`CH-`) | data@slf.ch | – | CC BY 4.0; IMIS-Rückfrage 10.11.2026 (DATA-2406), Antwort 23.11.2026: Anzeige erlaubt, Auflagen siehe „SLF IMIS“; die am 14.11.2026 entworfene Erinnerung ist hinfällig |
| LWD Salzburg (`AT-05`) | lawine.salzburg@geosphere.at | Abwesenheitsnotiz von lawine@salzburg.gv.at (14.11.2026: „keine Weiterleitung“); die Adresse im Impressum nicht mehr nehmen | 14.11.2026; Antwort bis 16.11.2026: privat und kommerziell verwertbar, freigegeben |
| LWD Kärnten (`AT-02`) | abt3.katastrophenschutz@ktn.gv.at | lawinenwarndienst.ktn.gv.at (die ältere lawine@ktn.gv.at nicht nehmen) | 14.11.2026; Antwort bis 16.11.2026: Verweis auf lawinenwarndienst.ktn.gv.at/info/opendata; CC BY 4.0 laut Euregio, freigegeben |
| LWD Steiermark (`AT-06`) | katastrophenschutz@stmk.gv.at | Lagebericht 2024, Impressum lawis.at | 14.11.2026 gesendet, Antwort steht aus |
| LWD Vorarlberg (`AT-08`) | lawinenwarndienst@lwz-vorarlberg.at | Lageberichte 2024 | 14.11.2026; Antwort 17.11.2026: frei nutzbar, freigegeben; wollte informiert werden, wenn die Anwendung online ist: am 18.11.2026 von Tobias beantwortet |
| ARPA Lombardia, Bormio (`IT-25`, Livigno) | nivometeo@arpalombardia.it | Bollettino Dezember 2025 | 14.11.2026; Antwort bis 16.11.2026 (Segreteria): Open Data über AINEVA, Quelle nennen; freigegeben |

Nach dem Versand das Datum eintragen; nach einer Freigabe `freigegeben` im Katalog ergänzen.

### Neue Region: Lawinenlage prüfen (Arbeitsregel seit 14.11.2026, Wunsch Tobias)

Bei jeder neuen Schnee-Region, ohne eigene Rückfrage:

1. Mikroregion bestimmen (`eaws`, Action „EAWS-Regionen zuordnen“) und den zuständigen Warndienst (`warndienst`).
2. Prüfen, ob der Dienst im Katalog unter `lawinendienste` steht und das Präfix in `freigegeben` enthalten ist. Wenn ja: fertig.
3. Wenn nein: Gibt es einen maschinenlesbaren Bericht (CAAML, EAWS-Sammlung), und unter welcher Lizenz? Steht eine offene Lizenz (z. B. CC BY) beim Dienst selbst, mit Quelle freigeben und hier vermerken.
4. Sonst: Adresse des Diensts recherchieren (bevorzugt aktuelles Impressum oder Kontaktseite, sonst Lagebericht); eine Adresse aus dem Impressum kann trotzdem veraltet sein (Salzburg, 14.11.2026), Quelle angeben, in die Kontakttabelle eintragen. Vorher prüfen, ob der Dienst schon angefragt ist (Tabelle oben), damit keine doppelte Anfrage entsteht.
5. Anfrage als Mail entwerfen, nach dem Muster der Anfragen vom 14.11.2026: Seite und Zweck, betroffene Regionen, Frage nach Erlaubnis und Lizenz, Umfang (nur Stufe und Probleme, Texte verlinkt, Quellenangabe mit Ausgabe- und Gültigkeitszeit, Abruf dreimal am Tag, Haftungshinweis), Verweis auf die bestehenden Freigaben, bis zur Antwort nur Link. Sprache des Diensts (Italien: italienisch, Frankreich: französisch), Absender Tobias Blank, wohinfahrma.de. Tobias verschickt selbst.
6. Bis zur Freigabe bleibt der Dienst ohne `freigegeben`; die Seite zeigt nur den Link zum Bericht.

### Mikroregionen

Seit 9.11.2026 haben alle Regionen echte IDs, bestimmt mit `tools/eaws_zuordnen.php` (Action „EAWS-Regionen zuordnen“): Grenzen der Mikroregionen aus `gitlab.com/eaws/eaws-regions` (CC BY 4.0), je Region Vorhersagepunkt, Anfahrt und fünf Punkte 5 km rundum. Livigno ist eine eigene Mikroregion (`IT-25-SO-LI`, Warndienst `lombardia`, Bericht in der EAWS-Sammlung unter `IT-25`, Lizenz offen). `eaws_namen` bleibt als Notbehelf für neue Regionen.

## Beim ersten echten Lauf prüfen

Stand 11.11.2026 (Action „Daten prüfen“): 0 bis 2 erledigt – Raster mit 294 Punkten ohne HTTP 429, alle Quellen grün, `elevation` als Liste angenommen (geliefert = Tourhöhe), `past_days` kommt an, Ensemble liefert `snow_depth`, aber `freezing_level_height` nur null (ECMWF und Ensemble), `snowfall_height` nur bei ICON. 3: Modell-Schneehöhe oft unter den Stationen (siehe README). 4 und 5: noch offen, bis die Saison beginnt (Euregio und Bayern 404, SLF ohne Berichtsteile). 6: siehe Vorrechnen in README.


0. Seit 9.11.2026: `schnee_raster/0` bis `/2` grün? Liefert best_match `snowfall_height` im ganzen Alpenraum, und kommen keine HTTP 429?

1. Action „Sammeln“ von Hand starten, Ausgabe von `--debug` ansehen: `schnee_vorhersage`, `schnee_ensemble`, `lawine/slf`, `lawine/euregio` grün?
2. Nimmt Open-Meteo `elevation` als Liste je Ort an? Liefern die Modelle `snowfall_height`, das Ensemble `snow_depth`, `freezing_level_height` und `past_days`? Wenn eine Variable einen Fehler auslöst, aus der Abfrage in `quellen_schnee()` nehmen.
3. Plausibel: Neuschnee und Schneehöhe mit lawinen.report bzw. slf.ch vergleichen. Die Schneehöhe aus dem Modell ist im Gebirge vermutlich zu niedrig.
4. Euregio-Pfad: kommt eine Datei, oder 404 auch für heute? Dann den Dateinamen im Verzeichnis `static.avalanche.report/bulletins/<datum>/` nachsehen.
5. SLF: Stimmt die Zuordnung „Oberengadin“? IDs eintragen.
6. Speicher und Rechenzeit der Seite (9 Regionen, Ensemble mit 11 Tagen).

## Datenquellen (Prüfung 8.11.2026)

| Bereich | Quelle | Lizenz | Stand |
|---|---|---|---|
| Lagebericht Schweiz | SLF, `aws.slf.ch/api/bulletin/caaml` | CC BY 4.0 | geprüft |
| Lagebericht Euregio | Albina, `static.avalanche.report` | Südtirol, Trentino CC BY; Tirol, Kärnten offen | teils |
| Lagebericht Bayern | `static.avalanche.report/eaws_bulletins` (seit 4.12.2026, vorher `static.lawinen-warnung.eu`), CAAML v6 JSON | Weiterverarbeitung erlaubt (10.11.2026) | eingebaut |
| Übrige Länder, AINEVA, Frankreich | – | offen bzw. eingeschränkt | später |
| Schneehöhe Stationen | Tirol: LWD/HD Tirol über data.gv.at (GeoJSON, stündlich, CC BY 4.0), seit 9.11.2026 eingebaut. Schweiz: SLF IMIS `measurement-api.slf.ch`, mit Zustimmung des SLF (Mail 23.11.2026) seit 23.11.2026 eingebaut, nur vom Server, ein- bis zweimal am Tag. Südtirol: `geoservices.buergernetz.bz.it/services/meteo/v1/` (CC0), seit 9.11.2026 eingebaut. GeoSphere TAWES und MeteoSchweiz eingebaut. Bayern: keine offene Schnittstelle gefunden. GeoSphere SNOWGRID (CC BY 4.0, Modell) eingebaut | Stand 23.11.2026 | eingebaut außer Bayern |
| Schnee und Wetter | Open-Meteo | CC BY 4.0 | Variablen dokumentiert, Verhalten im Gebirge ungeprüft |

Für die Rechnung nur Stufe und strukturierte Felder; Texte der Berichte nicht kürzen oder umschreiben, sondern verlinken.

## Nächste Schritte

1. ~~Erster echter Lauf~~ (abgeglichen 11.11.2026); Lageberichte und Zuordnung Oberengadin prüfen, sobald die Saison beginnt
2. ~~Tirol freigeben~~ (16.11.2026, dazu Salzburg, Kärnten, Lombardei; Vorarlberg 17.11.2026). Offen: Steiermark; ~~LWD Vorarlberg Bescheid geben~~ (18.11.2026); Lizenztext von AINEVA und Kärnten selbst lesen; Livigno: welche Zone im Lombardei-Bericht (nur `IT-25-SO-01` bis `-04` gesehen, nicht `IT-25-SO-LI`), bei ARPA Lombardia oder im AINEVA-Bericht nachsehen; Bayern: Messdaten erst über die angekündigte Schnittstelle
3. Schwellen (`SCHNEE_REGEL`, `SCHNEE_KAMM_HINWEIS`) und Tourhöhen aus eigener Erfahrung anpassen
4. Weitere Messstationen (~~SLF IMIS~~ seit 23.11.2026 im Oberengadin; weitere IMIS-Stationen für Livigno o. ä. möglich)
5. Verlauf über die Abrufe
6. Karte: Mikroregionen als Polygone (EAWS-Regionen, Lizenz im Repo prüfen); Relief und Schneehöhe als Fläche seit 18.11.2026. Später vielleicht eine zoombare Karte mit selbst gehosteten Kacheln (MapLibre, PMTiles), dafür alles auf der Karte neu bauen (am 18.11.2026 angeboten, Tobias wählte das Relief; recherchiert 7.12.2026, siehe „Zoombare Karte“)
7. Slogan für beide Modi

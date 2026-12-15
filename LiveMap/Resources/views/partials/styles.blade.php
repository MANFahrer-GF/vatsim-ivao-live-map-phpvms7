{{-- Leaflet bringt das Modul selbst mit (5.1). Seven laedt kein Leaflet-CSS
     (vendor.css ist dort auskommentiert) — ohne diese Zeile zerfiel die Karte
     in einen Kachelstapel (gemessen test.kant.ovh, 03.11.2026). Die Klassen
     `.leaflet-*` sind absichtlich global; ein zweites Leaflet-CSS des Themes
     stoert nicht. --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
<style>
                    /* ══════════════════════════════════════════════════════
                       Live-Karte 5.1 — alle eigenen Regeln unter .lm3
                       (#lm-root). kompakt wie 4.7.9, Optik 5.1 neu, Farben aus den Einstellungen.
                       ══════════════════════════════════════════════════════ */
                    .lm-hidden { display: none !important; }
                    .lm3 .lm-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

                    /* Neugestaltung 5.1 (Thomas 03.11.2026: „altbacken“): flache Flaechen mit
                       Haarlinie statt Verlaufsbalken, ein Akzent, Werkzeuge als eine Gruppe,
                       getoente Phasen-Pillen. Schriftgroessen und Zeilenhoehen wie 4.7.9. */
                    .lm3 {
                        --lm-primary: {{ $flightsHeaderStart }};
                        --lm-flaeche: {{ $boxBackgroundRgba }};
                        --lm-flaeche-2: #f3f5f8;
                        --lm-text: #101c2e;
                        --lm-text-2: #5d6b7c;
                        --lm-linie: rgba(16, 28, 46, .09);
                        --lm-zeile-hover: {{ $lmHexToRgba($lmToenung($flightsHeaderStart), 0.06) }};
                        --lm-gewaehlt: {{ $lmHexToRgba($lmToenung($flightsHeaderStart), 0.12) }};
                        /* Akzent = Verwaltungsfarbe „Kopf der Flugliste“ (frueher der Verlaufsbalken) */
                        --lm-akzent: var(--lm-primary);
                        --lm-akzent-text: {{ $lmSchriftAuf($flightsHeaderStart) }};
                        --lm-schatten: 0 1px 2px rgba(16,24,40,.06), 0 8px 24px -6px rgba(16,24,40,.22);
                        --lm-gold: #E8B131;
                        --lm-r: 12px;
                        --lm-rand: 10px;
                        --lm-unten: 26px;   /* Platz fuer die Leaflet-Quellenzeile */
                        --lm-zoom: 44px;    /* Spalte der Zoom-Knoepfe */
                        --lm-rechts: 300px;
                        position: relative;
                        width: 100%;
                        overflow: hidden;
                        border-radius: inherit;
                        color: var(--lm-text);
                        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                        font-size: 13px;
                        line-height: 1.35;
                        font-variant-numeric: tabular-nums;
                        isolation: isolate;
                        text-align: left;
                    }
                    .lm3.ist-dunkel {
                        --lm-flaeche: rgba(20, 27, 39, 0.94);
                        --lm-flaeche-2: rgba(255, 255, 255, .04);
                        --lm-text: #e6ebf2;
                        --lm-text-2: #8d9bae;
                        --lm-linie: rgba(255, 255, 255, .08);
                        --lm-zeile-hover: {{ $lmHexToRgba($lmAkzentDunkel, 0.07) }};
                        --lm-gewaehlt: {{ $lmHexToRgba($lmAkzentDunkel, 0.14) }};
                        --lm-akzent: {{ $lmAkzentDunkel }};
                        --lm-akzent-text: {{ $lmSchriftAuf($lmAkzentDunkel) }};
                        --lm-schatten: 0 1px 2px rgba(0,0,0,.3), 0 10px 28px -6px rgba(0,0,0,.6);
                    }
                    .lm3 *, .lm3 *::before, .lm3 *::after { box-sizing: border-box; }
                    /* Die Kartenflaeche traegt die Hoehe; Startwert, das Skript setzt sie aus
                       Fenster minus Seitenkopf (Einstellung Mindest-/Hoechsthoehe). */
                    .lm3-flaeche { position: relative; height: clamp({{ $lmMinHoehe }}px, calc(100vh - 160px), {{ $lmMaxHoehe }}px); overflow: hidden; }
                    .lm3 #map { position: absolute; inset: 0; width: 100%; height: 100%; transition: filter .3s ease; background: #dfe6ee; z-index: 0; }
                    .lm3.ist-dunkel #map { background: #0d1726; }
                    .lm3 .dark-map { filter: brightness(0.55) contrast(1.15) saturate(1.05); }
                    .lm3 button { font: inherit; margin: 0; }
                    .lm3 button:focus-visible, .lm3 select:focus-visible, .lm3 a:focus-visible { outline: 2px solid var(--lm-akzent); outline-offset: 2px; }

                    /* Schwebende Flaechen ueber der Karte: halbdurchsichtig mit Weichzeichner */
                    .lm3-ui .lm3-tafel, .lm3-werkzeuge, .lm3-box, .lm3-detail, .lm3 .leaflet-control-zoom {
                        -webkit-backdrop-filter: blur(12px) saturate(1.4); backdrop-filter: blur(12px) saturate(1.4);
                    }

                    /* ── Raster ueber der Karte ── */
                    .lm3-ui {
                        position: absolute; inset: 0; z-index: 1000; pointer-events: none;
                        display: grid;
                        grid-template-columns: var(--lm-zoom) minmax(0, 1fr) var(--lm-rechts);
                        column-gap: var(--lm-rand);
                        padding: calc(var(--lm-rand) + var(--lm-oben-frei, 0px)) var(--lm-rand) var(--lm-unten) var(--lm-rand);
                    }
                    .lm3-mitte {
                        grid-column: 2; min-width: 0; min-height: 0;
                        display: flex; justify-content: center; align-items: flex-start;
                        container-type: inline-size; container-name: lmmitte;
                    }
                    .lm3-rechts {
                        grid-column: 3; min-width: 0; min-height: 0;
                        display: flex; flex-direction: column; align-items: stretch; gap: 8px;
                    }
                    .lm3-tafel, .lm3-wz, .lm3-box, .lm3-detail { pointer-events: auto; }

                    /* ── Tafel oben: schwebende Leiste, aufklappbar (wie 4.7.9) ── */
                    .lm3-tafel {
                        display: flex; flex-direction: column; max-height: 100%; max-width: 100%;
                        width: max-content; min-width: 0;
                        border-radius: var(--lm-r); box-shadow: var(--lm-schatten); overflow: hidden;
                        background: var(--lm-flaeche); border: 1px solid var(--lm-linie);
                        --lm-sp: 148px 104px 46px 60px 44px 110px 50px 92px minmax(72px, 1fr);
                    }
                    /* Lage „aus“: das Skript setzt hidden; display:flex oben darf es nicht ueberstimmen */
                    .lm3 .lm3-tafel[hidden] { display: none !important; }
                    .lm3-tafel-kopf {
                        flex: 0 0 auto; display: flex; align-items: center; gap: 12px;
                        padding: 9px 12px 9px 14px; border: 0; cursor: pointer; user-select: none; width: 100%;
                        background: transparent; color: var(--lm-text);
                        font-size: 12.5px; font-weight: 600; white-space: nowrap;
                    }
                    .lm3-tafel-kopf:hover { background: var(--lm-zeile-hover); }
                    .lm3-kopf-stat { display: inline-flex; align-items: center; gap: 7px; color: var(--lm-text-2); }
                    .lm3-kopf-stat b { font-weight: 750; font-size: 14px; color: var(--lm-text); }
                    .lm3-kopf-trenner { width: 1px; height: 16px; background: var(--lm-linie); }
                    .lm3-chevron { margin-left: auto; display: inline-flex; width: 22px; height: 22px; align-items: center; justify-content: center; border-radius: 6px; color: var(--lm-text-2); transition: transform .2s; }
                    .lm3-chevron svg { width: 16px; height: 16px; }
                    .lm3-tafel-kopf[aria-expanded="true"] .lm3-chevron { transform: rotate(180deg); }
                    .lm3-tafel-kopf[aria-expanded="true"] { border-bottom: 1px solid var(--lm-linie); }
                    .lm3-punkt { width: 8px; height: 8px; border-radius: 50%; background: #98a2b3; display: inline-block; flex: 0 0 auto; }
                    .lm3-punkt.ist-live { background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.22); animation: lm3-puls 2.4s ease-in-out infinite; }
                    .lm3-punkt.ist-fehler { background: #ef4444; }
                    @keyframes lm3-puls { 50% { box-shadow: 0 0 0 5px rgba(34,197,94,.08); } }
                    @media (prefers-reduced-motion: reduce) { .lm3-punkt.ist-live { animation: none; } }
                    .lm3-tafel-inhalt { display: flex; flex-direction: column; min-height: 0; flex: 1 1 auto; }
                    .lm3-tafel-inhalt[hidden] { display: none; }

                    /* Reiter als kompakte Segmente; unten ist diese Zeile der Kopf */
                    .lm3-reiter { display: flex; align-items: center; gap: 4px; padding: 6px 8px; min-width: 0; border-bottom: 1px solid var(--lm-linie); flex: 0 0 auto; }
                    .lm3-reiter > .lm3-punkt { margin: 0 6px 0 4px; }
                    .lm3-reiter [role="tab"] {
                        flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border: 0; border-radius: 8px;
                        white-space: nowrap; background: none; cursor: pointer;
                        font-size: 12px; font-weight: 600; color: var(--lm-text-2);
                    }
                    .lm3-reiter [role="tab"]:hover { color: var(--lm-text); background: var(--lm-zeile-hover); }
                    .lm3-reiter [role="tab"][aria-selected="true"] { color: var(--lm-text); background: var(--lm-gewaehlt); }
                    .lm3-tabzahl { display: inline-block; min-width: 18px; text-align: center; font-size: 10.5px; font-weight: 700; border-radius: 999px; padding: 1px 6px; background: var(--lm-flaeche-2); color: var(--lm-text-2); }
                    [aria-selected="true"] > .lm3-tabzahl { background: var(--lm-akzent); color: var(--lm-akzent-text); }
                    .lm3-filter { display: flex; align-items: center; margin: 0 0 0 auto; padding-left: 8px; min-width: 0; flex: 0 1 auto; }
                    .lm3-filter[hidden] { display: none; }
                    .lm3-filter select { font-size: 11.5px; padding: 3px 6px; border-radius: 7px; border: 1px solid var(--lm-linie); background: var(--lm-flaeche-2); color: var(--lm-text); max-width: 130px; width: 100%; min-width: 64px; }
                    .lm3.ist-dunkel .lm3-filter select { color-scheme: dark; }

                    .lm3-thead {
                        flex: 0 0 auto; padding: 5px 14px; border-bottom: 1px solid var(--lm-linie);
                        font-size: 10.5px; font-weight: 600; color: var(--lm-text-2); letter-spacing: .05em; text-transform: uppercase;
                    }
                    .lm3-thead[hidden] { display: none; }
                    .lm3-th {
                        display: inline-flex; align-items: center; gap: 4px; min-width: 0; padding: 2px 0; border: 0; background: none;
                        color: inherit; font: inherit; letter-spacing: inherit; text-transform: inherit; text-align: left; cursor: pointer; white-space: nowrap; overflow: hidden;
                    }
                    .lm3-th:hover, .lm3-th.ist-sortiert { color: var(--lm-text); }
                    .lm3-th.ist-sortiert::after { content: ''; flex: 0 0 auto; border: 4px solid transparent; border-top-color: currentColor; margin-top: 4px; }
                    .lm3-th.ist-sortiert[data-richtung="auf"]::after { border-top-color: transparent; border-bottom-color: currentColor; margin: 0 0 4px; }
                    .lm3-g-akt { display: grid; grid-template-columns: var(--lm-sp); column-gap: 6px; align-items: center; }
                    .lm3-g-plan { display: grid; grid-template-columns: 148px 104px 70px minmax(72px, 1fr); column-gap: 6px; align-items: center; }
                    .lm3-zeilen { overflow-y: auto; overflow-x: hidden; min-height: 0; max-height: 196px; flex: 0 1 auto; }
                    .lm3-zeile {
                        width: 100%; padding: 6px 14px; min-height: 34px; border: 0; border-bottom: 1px solid var(--lm-linie);
                        background: none; color: var(--lm-text); text-align: left; cursor: pointer; font-size: 12.5px;
                    }
                    .lm3-zeile:last-child { border-bottom: 0; }
                    .lm3-zeile:hover { background: var(--lm-zeile-hover); }
                    .lm3-zeile.ist-gewaehlt { background: var(--lm-gewaehlt); box-shadow: inset 3px 0 0 var(--lm-akzent); }
                    .lm3-zeile.ist-offline { opacity: .5; }
                    .lm3-zeile.lm3-g-plan { cursor: default; }
                    .lm3-zeile > span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                    .lm3-zeile .lm3-sc { color: var(--lm-text-2); }
                    .lm3-flug { display: flex !important; align-items: center; gap: 8px; }
                    .lm3-flug b { font-weight: 700; overflow: hidden; text-overflow: ellipsis; }
                    .lm3-logo { width: 40px; height: 18px; flex: 0 0 40px; display: inline-flex; align-items: center; justify-content: center; background: #fff; border-radius: 5px; box-shadow: inset 0 0 0 1px rgba(16,28,46,.08); overflow: hidden; }
                    .lm3-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
                    .lm3-logo.ist-text { background: var(--lm-flaeche-2); box-shadow: inset 0 0 0 1px var(--lm-linie); color: var(--lm-text-2); font-size: 9.5px; font-weight: 800; letter-spacing: .06em; }
                    .lm3-pfeil { color: var(--lm-text-2); }
                    /* Phase: getoente Pille mit Punkt; ohne color-mix volle Farbe */
                    .lm3-pille {
                        display: inline-flex; align-items: center; gap: 5px; max-width: 100%; padding: 2px 8px 2px 7px; border-radius: 999px;
                        font-size: 11px; font-weight: 650; overflow: hidden; text-overflow: ellipsis; vertical-align: middle;
                        background: var(--ph, #94a3b8); color: #0b1f3a;
                        background: color-mix(in srgb, var(--ph, #94a3b8) 16%, transparent);
                        color: color-mix(in srgb, var(--ph, #94a3b8) 62%, var(--lm-text));
                    }
                    .lm3-pille::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--ph, #94a3b8); flex: 0 0 auto; }
                    .lm3-zeile > .lm3-sp-dist { display: flex; align-items: center; gap: 8px; }
                    .lm3-rest { flex: 0 0 auto; min-width: 54px; }
                    .lm3-fort { display: block; flex: 1 1 auto; min-width: 0; max-width: 56px; height: 4px; border-radius: 2px; background: var(--lm-linie); overflow: hidden; }
                    .lm3-fort > i { display: block; height: 100%; border-radius: 2px; background: var(--ph, #10b981); }
                    .lm3-leer { padding: 14px 12px; margin: 0; text-align: center; font-size: 11.5px; color: var(--lm-text-2); }
                    .lm3-meldung { margin: 0; padding: 7px 14px; font-size: 11.5px; color: #b42318; background: #fef3f2; border-bottom: 1px solid var(--lm-linie); }
                    .lm3.ist-dunkel .lm3-meldung { background: #3a1d1d; color: #fda29b; }
                    .lm3-meldung[hidden] { display: none; }
                    .lm3-nochmal { margin-left: 8px; border: 1px solid currentColor; background: none; color: inherit; border-radius: 6px; padding: 1px 8px; cursor: pointer; font-size: 11px; }

                    /* ── Tafel unten: Liste unter der Karte, ganze Breite, nichts abgeschnitten ── */
                    .lm3 .lm3-signatur { margin: 0; padding: 5px 12px 6px; border-top: 1px solid var(--lm-linie); background: var(--lm-flaeche); color: var(--lm-text-2); font-size: 10.5px; line-height: 1.4; text-align: right; letter-spacing: .01em; opacity: .85; }
                    .lm3 .lm3-signatur span[aria-hidden] { color: #e5484d; }
                    .lm3-unten { container-type: inline-size; container-name: lmmitte; border-top: 1px solid var(--lm-linie); background: var(--lm-flaeche); }
                    .lm3-unten .lm3-tafel {
                        width: 100%; max-width: none; max-height: none; border-radius: 0; box-shadow: none; border: 0; background: transparent;
                        --lm-sp: minmax(148px, 1.4fr) minmax(104px, 1fr) 46px 60px 44px 110px 50px 92px minmax(72px, 1.2fr);
                    }
                    .lm3-unten .lm3-reiter { padding: 8px 10px; }
                    .lm3-unten .lm3-thead { background: var(--lm-flaeche-2); }
                    .lm3-unten .lm3-g-plan { grid-template-columns: minmax(150px, 1.4fr) minmax(110px, 1fr) 96px minmax(100px, 1.2fr); }
                    .lm3-unten .lm3-zeilen { max-height: none; overflow: visible; }
                    /* Unten mit Platz: groessere Schrift, Textspalten mit Mindestbreiten fuer
                       lange Namen/Routen bei 15 px (Abnahme 5.2.2), Rest gewichtet verteilt —
                       sonst schluckt eine Spalte den ganzen Platz. Summe der Minima 856 px
                       + 8 x 6 px Abstand + 28 px Innenabstand = 932 <= 1000. */
                    @container lmmitte (min-width: 1000px) {
                        .lm3-unten .lm3-tafel { --lm-sp: minmax(148px, 1.2fr) minmax(124px, 1fr) minmax(52px, .6fr) minmax(72px, .7fr) minmax(48px, .6fr) minmax(116px, 1fr) minmax(60px, .6fr) minmax(104px, .9fr) minmax(132px, 1.2fr); }
                        .lm3-unten .lm3-zeile { font-size: 15px; }
                        .lm3-unten .lm3-thead { font-size: 12px; }
                        .lm3-unten .lm3-pille { font-size: 13px; }
                    }

                    /* Tafel gibt Spalten ab, statt ueber die rechte Spalte zu wachsen
                       (Selektoren mit .lm3 davor, damit sie auch die Tafel unten treffen) */
                    /* Zuerst fallen die neuen Spalten (5.2): Typ, dann ETA. Ab 720 px
                       wieder genau die Stufen von 5.1.1. */
                    @container lmmitte (max-width: 803px) {
                        .lm3 .lm3-tafel { --lm-sp: 148px 104px 60px 44px 110px 50px 92px minmax(72px, 1fr); }
                        .lm3 .lm3-tafel .lm3-g-akt .lm3-sp-typ { display: none !important; }
                    }
                    @container lmmitte (max-width: 751px) {
                        .lm3 .lm3-tafel { --lm-sp: 148px 104px 60px 44px 110px 92px minmax(72px, 1fr); }
                        .lm3 .lm3-tafel .lm3-g-akt .lm3-sp-typ, .lm3 .lm3-tafel .lm3-sp-eta { display: none !important; }
                    }
                    @container lmmitte (max-width: 720px) {
                        .lm3 .lm3-tafel { --lm-sp: 140px 100px 60px 44px 110px minmax(80px, 1fr); }
                        .lm3 .lm3-tafel .lm3-sp-pilot, .lm3 .lm3-tafel .lm3-g-akt .lm3-sp-typ, .lm3 .lm3-tafel .lm3-sp-eta { display: none !important; }
                    }
                    @container lmmitte (max-width: 600px) {
                        .lm3 .lm3-tafel { --lm-sp: 140px 100px 60px 44px minmax(80px, 1fr); }
                        .lm3 .lm3-tafel .lm3-sp-pilot, .lm3-tafel .lm3-sp-dist, .lm3-tafel .lm3-g-akt .lm3-sp-typ, .lm3-tafel .lm3-sp-eta { display: none !important; }
                        .lm3 .lm3-g-plan { grid-template-columns: 140px 100px minmax(60px, 1fr); }
                        .lm3 .lm3-g-plan .lm3-sp-pilot { display: none; }
                    }
                    @container lmmitte (max-width: 480px) {
                        .lm3 .lm3-tafel { --lm-sp: minmax(0, 1fr) 96px minmax(70px, 96px); }
                        .lm3 .lm3-tafel .lm3-sp-pilot, .lm3-tafel .lm3-sp-dist, .lm3-tafel .lm3-sp-alt, .lm3-tafel .lm3-sp-gs, .lm3-tafel .lm3-g-akt .lm3-sp-typ, .lm3-tafel .lm3-sp-eta { display: none !important; }
                        .lm3 .lm3-g-plan { grid-template-columns: minmax(0, 1fr) 96px; }
                        .lm3 .lm3-g-plan .lm3-sp-zeit { display: none; }
                        .lm3 .lm3-tafel-kopf { gap: 10px; padding: 9px 12px; }
                        .lm3 .lm3-reiter [role="tab"] { padding: 5px 7px; }
                        /* Rufzeichen vor Logo: schmal bleibt das Rufzeichen lesbar */
                        .lm3 .lm3-zeile .lm3-logo { display: none; }
                    }


                    /* ══ Ausfuehrliche Ansicht (5.4, Schalter „Detailed view“): alles unter .lm3--gross ══
                       Reiter, darunter Flugkachel und Tafel mit zwei Textzeilen und grossen Logos. */
                    .lm3--gross .lm3-unten { --lm-gr-rand: 18px; }
                    .lm3--gross .lm3-2 { display: block; margin-top: 2px; font-size: 12.5px; font-weight: 500; color: var(--lm-text-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                    /* Reiter als Ueberschrift der Tabelle: kein Kasten, nur ein Strich auf der
                       Tabellenlinie (Thomas 15.12.2026: grosse Knoepfe und Umrandung verworfen) */
                    .lm3--gross .lm3-unten .lm3-reiter { align-items: flex-end; gap: 32px; padding: 20px var(--lm-gr-rand) 0; }
                    .lm3--gross .lm3-unten .lm3-reiter [role="tab"] { margin-bottom: -1px; padding: 0 0 13px; font-size: 19px; font-weight: 700; border-radius: 0; background: none; color: var(--lm-text-2); }
                    .lm3--gross .lm3-unten .lm3-reiter [role="tab"]:hover { color: var(--lm-text); background: none; }
                    .lm3--gross .lm3-unten .lm3-reiter [role="tab"][aria-selected="true"] { color: var(--lm-text); background: none; box-shadow: inset 0 -3px 0 var(--lm-akzent); }
                    .lm3--gross .lm3-tabzahl { margin-left: 5px; font-size: 13px; padding: 2px 9px; vertical-align: 2px; }
                    .lm3--gross .lm3-unten .lm3-reiter > .lm3-punkt { order: 2; margin: 0 0 22px auto; }
                    .lm3--gross .lm3-unten .lm3-filter { order: 3; margin: 0 0 10px -18px; }
                    .lm3--gross .lm3-filter select { font-size: 14px; padding: 7px 10px; max-width: 190px; }
                    .lm3--gross .lm3-unten .lm3-thead { background: var(--lm-flaeche); }
                    .lm3-tab-kurz { display: none; }
                    .lm3--gross .lm3-unten .lm3-thead { font-size: 12px; padding: 9px var(--lm-gr-rand); }
                    .lm3--gross .lm3-unten .lm3-zeile { padding: 12px var(--lm-gr-rand); min-height: 68px; font-size: 17px; }
                    .lm3--gross .lm3-unten .lm3-flug { gap: 14px; }
                    .lm3--gross .lm3-fn { min-width: 0; }
                    .lm3--gross .lm3-fn b { display: block; font-size: 18px; white-space: nowrap; }
                    .lm3--gross .lm3-unten .lm3-logo { width: 104px; height: 42px; flex-basis: 104px; padding: 5px 8px; border-radius: 7px; font-size: 17px; }
                    .lm3--gross .lm3-unten .lm3-pille { font-size: 14px; padding: 4px 11px 4px 9px; }
                    .lm3--gross .lm3-zeile > .lm3-sp-dist { display: grid; grid-template-columns: auto minmax(40px, 1fr); align-items: center; gap: 0 10px; }
                    .lm3--gross .lm3-sp-dist .lm3-2 { grid-column: 1 / -1; }
                    .lm3--gross .lm3-fort { max-width: none; height: 6px; border-radius: 3px; }
                    .lm3--gross .lm3-unten .lm3-leer { padding: 28px 16px; font-size: 15px; }
                    .lm3--gross .lm3-unten .lm3-tafel { --lm-sp: minmax(250px, 1.5fr) minmax(170px, 1.5fr) 82px 112px 92px minmax(150px, 1fr) 72px 124px minmax(124px, 1fr); }
                    .lm3--gross .lm3-unten .lm3-g-akt, .lm3--gross .lm3-unten .lm3-g-plan { column-gap: 14px; }
                    .lm3--gross .lm3-unten .lm3-g-plan { grid-template-columns: minmax(250px, 1.5fr) minmax(190px, 1.6fr) 110px 110px 84px 84px minmax(130px, 1fr); }
                    /* Wird es enger, fallen Spalten weg; ihre Werte stehen in der Kachel */
                    @container lmmitte (max-width: 1329px) {
                        .lm3--gross .lm3-unten .lm3-tafel { --lm-sp: minmax(226px, 1.4fr) minmax(124px, 1fr) 104px 84px minmax(136px, 1fr) 66px 124px minmax(106px, .8fr); }
                        .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-typ { display: none !important; }
                    }
                    @container lmmitte (max-width: 1115px) {
                        .lm3--gross .lm3-unten .lm3-tafel { --lm-sp: minmax(232px, 1.4fr) minmax(118px, 1fr) 100px minmax(130px, 1fr) 124px minmax(100px, .8fr); }
                        .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-gs, .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-eta { display: none !important; }
                        .lm3--gross .lm3-unten .lm3-g-plan { grid-template-columns: minmax(236px, 1.4fr) minmax(120px, 1fr) 100px 84px minmax(110px, .8fr); }
                        .lm3--gross .lm3-unten .lm3-g-plan .lm3-sp-weit, .lm3--gross .lm3-unten .lm3-g-plan .lm3-sp-an { display: none !important; }
                    }
                    @container lmmitte (max-width: 915px) {
                        .lm3--gross .lm3-unten .lm3-tafel { --lm-sp: minmax(190px, 1.4fr) minmax(110px, 1fr) 96px 124px; }
                        .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-dist, .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-pilot { display: none !important; }
                        .lm3--gross .lm3-unten .lm3-g-plan { grid-template-columns: minmax(190px, 1.4fr) minmax(110px, 1fr) 90px 76px; }
                        .lm3--gross .lm3-unten .lm3-g-plan .lm3-sp-pilot { display: none !important; }
                        .lm3--gross .lm3-unten .lm3-logo { width: 76px; height: 34px; flex-basis: 76px; }
                    }
                    @container lmmitte (max-width: 600px) {
                        .lm3--gross .lm3-unten > * { --lm-gr-rand: 12px; }
                        .lm3--gross .lm3-unten .lm3-reiter { gap: 20px; padding-top: 14px; }
                        .lm3--gross .lm3-unten .lm3-reiter [role="tab"] { font-size: 17px; }
                        .lm3--gross .lm3-unten .lm3-filter { margin-left: -10px; }
                        .lm3--gross .lm3-tabzahl { margin-left: 3px; padding: 1px 7px; }
                        .lm3--gross .lm3-filter select { font-size: 13px; padding: 6px 4px; min-width: 76px; }
                        .lm3-tab-lang { display: none; }
                        .lm3-tab-kurz { display: inline; }
                        .lm3--gross .lm3-unten .lm3-tafel { --lm-sp: minmax(0, 1fr) 84px 106px; }
                        .lm3--gross .lm3-unten .lm3-g-akt .lm3-sp-alt { display: none !important; }
                        .lm3--gross .lm3-unten .lm3-g-plan { grid-template-columns: minmax(0, 1fr) 84px 60px; }
                        .lm3--gross .lm3-unten .lm3-g-plan .lm3-sp-typ { display: none !important; }
                        .lm3--gross .lm3-unten .lm3-g-plan .lm3-sp-zeit { display: block !important; }
                        .lm3--gross .lm3-unten .lm3-g-akt, .lm3--gross .lm3-unten .lm3-g-plan { column-gap: 8px; }
                        .lm3--gross .lm3-unten .lm3-zeile { font-size: 14px; padding: 10px 12px; }
                        .lm3--gross .lm3-unten .lm3-thead { padding: 8px 12px; }
                        .lm3--gross .lm3-fn b { font-size: 15.5px; }
                        .lm3--gross .lm3-unten .lm3-pille { font-size: 12px; padding: 3px 8px; }
                    }

                    /* Flugkachel */
                    .lm3-kachel { flex: none; border-bottom: 1px solid var(--lm-linie); }
                    .lm3--gross .lm3-zeile.lm3-g-plan { cursor: pointer; }
                    .lm3-kachel[hidden] { display: none; }
                    .lm3-k-kopf { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 22px; padding: 12px var(--lm-gr-rand); background: var(--lm-flaeche-2); border-bottom: 1px solid var(--lm-linie); }
                    .lm3-k-logo { display: flex; align-items: center; justify-content: center; width: 148px; height: 54px; padding: 7px 12px; border-radius: 8px; background: #fff; box-shadow: inset 0 0 0 1px rgba(16,28,46,.1); }
                    .lm3-k-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
                    .lm3-k-wer { min-width: 0; }
                    .lm3-k-wer b { display: block; font-size: 21px; line-height: 1.2; font-weight: 750; }
                    .lm3-k-wer span { font-size: 13.5px; color: var(--lm-text-2); }
                    .lm3-k-pilot { padding-left: 22px; border-left: 1px solid var(--lm-linie); }
                    .lm3-k-pilot b { font-size: 17px; line-height: 1.45; }
                    .lm3-k-rechts { margin-left: auto; display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
                    .lm3-k-rechts .lm3-pille { font-size: 14px; padding: 5px 12px 5px 10px; }
                    .lm3-k-alter { font-size: 13px; color: var(--lm-text-2); margin-right: 6px; }
                    .lm3-k-rechts .lm3-knopf { display: inline-flex; align-items: center; min-height: 34px; padding: 4px 13px; font-size: 13.5px; text-decoration: none; }
                    .lm3-k-rechts .lm3-knopf:hover { border-color: var(--lm-akzent); }
                    .lm3-k-weg { display: grid; grid-template-columns: minmax(110px, auto) minmax(0, 1fr) minmax(110px, auto); align-items: center; gap: 26px; padding: 14px var(--lm-gr-rand) 10px; }
                    .lm3-k-ort b { display: block; font-size: 26px; line-height: 1.1; font-weight: 800; letter-spacing: .02em; }
                    .lm3-k-ort span { font-size: 13px; color: var(--lm-text-2); }
                    .lm3-k-ort.ist-ziel { text-align: right; }
                    .lm3-k-balken { height: 8px; border-radius: 4px; background: var(--lm-linie); overflow: hidden; }
                    .lm3-k-balken i { display: block; height: 100%; border-radius: 4px; background: var(--ph, var(--lm-akzent)); }
                    .lm3-k-zahlen { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 2px 16px; margin-top: 7px; font-size: 14px; color: var(--lm-text-2); }
                    .lm3-k-zahlen b { color: var(--lm-text); }
                    .lm3-k-werte { display: flex; flex-wrap: wrap; gap: 12px 22px; margin: 0; padding: 12px var(--lm-gr-rand) 14px; border-top: 1px solid var(--lm-linie); }
                    .lm3-k-werte > * { min-width: 66px; }
                    .lm3-k-werte dt { margin: 0 0 1px; font-size: 12px; font-weight: 600; color: var(--lm-text-2); }
                    .lm3-k-werte dd { margin: 0; font-size: 18px; font-weight: 700; white-space: nowrap; }
                    .lm3-kachel .lm3-badges { gap: 6px; padding: 0 var(--lm-gr-rand) 14px; }
                    .lm3-kachel .lm3-badge { font-size: 12.5px; padding: 3px 9px; }
                    .lm3-kachel .lm3-flag { margin: 0; font-size: 12.5px; }
                    @container lmmitte (max-width: 760px) {
                        .lm3-k-pilot { padding-left: 0; border-left: 0; }
                        .lm3-k-rechts { margin-left: 0; }
                        .lm3-k-weg { grid-template-columns: 1fr 1fr; gap: 8px 16px; }
                        .lm3-k-linie { grid-column: 1 / -1; grid-row: 2; }
                        .lm3-k-werte { display: grid; grid-template-columns: repeat(auto-fill, minmax(96px, 1fr)); gap: 12px 16px; }
                        .lm3-k-werte > .lm3-k-2 { grid-column: span 2; }
                        .lm3-k-logo { width: 112px; height: 44px; }
                    }
                    @container lmmitte (max-width: 520px) {
                        .lm3-k-kopf { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px 12px; padding-top: 10px; padding-bottom: 10px; }
                        .lm3-k-logo { width: 92px; height: 38px; padding: 5px 8px; }
                        .lm3-k-wer b { font-size: 18px; }
                        .lm3-k-wer span { font-size: 12.5px; }
                        .lm3-k-pilot, .lm3-k-rechts { grid-column: 1 / -1; }
                        .lm3-k-pilot { display: flex; align-items: baseline; gap: 8px; }
                        .lm3-k-pilot b { font-size: 15px; }
                        .lm3-k-rechts .lm3-knopf { min-height: 40px; }
                        .lm3-k-weg { align-items: start; padding-top: 10px; }
                        .lm3-k-ort b { font-size: 21px; }
                        .lm3-k-ort span { display: block; font-size: 12px; line-height: 1.3; }
                        .lm3-k-werte { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px 10px; padding-top: 10px; padding-bottom: 10px; }
                        .lm3-k-werte dd { font-size: 14.5px; }
                    }

                    /* ── Werkzeuge (oben rechts): eine Knopfgruppe ── */
                    .lm3-werkzeuge {
                        flex: 0 0 auto; align-self: flex-end; display: inline-flex; gap: 2px; padding: 3px;
                        border-radius: var(--lm-r); background: var(--lm-flaeche); border: 1px solid var(--lm-linie); box-shadow: var(--lm-schatten);
                        pointer-events: auto;
                    }
                    .lm3-wz {
                        position: relative; display: inline-flex; align-items: center; justify-content: center;
                        width: 34px; height: 34px; padding: 0; border-radius: 9px; cursor: pointer;
                        border: 0; background: transparent; color: var(--lm-text-2);
                        transition: background-color .15s, color .15s;
                    }
                    .lm3-wz svg { width: 18px; height: 18px; }
                    .lm3-wz-text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
                    .lm3-wz:hover { background: var(--lm-zeile-hover); color: var(--lm-text); }
                    .lm3-wz[aria-expanded="true"], .lm3-wz.active { background: var(--lm-akzent); color: var(--lm-akzent-text); }
                    .lm3-wz[hidden] { display: none; }
                    .lm3-wz .vatsim-dot { position: absolute; top: 5px; right: 5px; width: 7px; height: 7px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 2px var(--lm-flaeche); display: none; }
                    .lm3-wz .vatsim-dot.live { display: block; }

                    /* ── Kaesten Netz / Wetter / Kartenstil ── */
                    .lm3-box {
                        flex: 0 1 auto; min-height: 0; overflow-y: auto; padding: 12px;
                        background: var(--lm-flaeche); border-radius: var(--lm-r); box-shadow: var(--lm-schatten); border: 1px solid var(--lm-linie);
                    }
                    .lm3-box[hidden] { display: none; }
                    .lm3-box-titel { font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--lm-text-2); margin-bottom: 8px; }
                    .lm3-reihe { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 6px; }
                    .lm3-raster { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
                    .lm3-breit { grid-column: 1 / -1; }
                    .lm3-schalter {
                        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
                        min-height: 30px; padding: 4px 8px; border-radius: 8px; cursor: pointer;
                        border: 1px solid var(--lm-linie); background: var(--lm-flaeche-2); color: var(--lm-text); font-size: 12px; font-weight: 600;
                        transition: background-color .15s, border-color .15s;
                    }
                    .lm3-schalter:hover { border-color: var(--lm-akzent); }
                    .lm3-schalter.active { background: var(--lm-akzent); border-color: var(--lm-akzent); color: var(--lm-akzent-text); }
                    /* Status-Punkt im Netz-Schalter: nur wenn das Netz an ist; grau = laedt,
                       gruen = Daten da, rot = Abruf fehlgeschlagen */
                    .lm3 .map-network-dot { width: 7px; height: 7px; border-radius: 50%; background: #98a2b3; display: none; box-shadow: 0 0 0 2px rgba(255,255,255,.55); }
                    .lm3 .lm3-schalter.active .map-network-dot { display: inline-block; }
                    .lm3 .map-network-dot.live { background: #22c55e; }
                    .lm3 .map-network-dot.fehler { background: #ef4444; }
                    /* Alle anderen Ein/Aus-Schalter (Piloten, Lotsen, FIR-Sektoren, Wetter):
                       gruener Punkt, solange eingeschaltet — einheitlich mit VATSIM/IVAO */
                    .lm3 .lm3-schalter.vatsim-btn::before, .lm3 .lm3-schalter.weather-btn::before {
                        content: ''; flex: 0 0 auto; width: 7px; height: 7px; border-radius: 50%;
                        background: #22c55e; box-shadow: 0 0 0 2px rgba(255,255,255,.55); display: none;
                    }
                    .lm3 .lm3-schalter.vatsim-btn.active::before, .lm3 .lm3-schalter.weather-btn.active::before { display: inline-block; }
                    .lm3-statistik { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-top: 8px; font-size: 11px; color: var(--lm-text-2); text-align: center; }
                    .lm3-regler { display: flex; align-items: center; gap: 10px; margin-top: 10px; font-size: 12px; font-weight: 600; color: var(--lm-text-2); }
                    .lm3-regler label { margin: 0; }
                    .lm3-regler input { flex: 1 1 auto; min-width: 0; accent-color: var(--lm-akzent); }
                    .lm3-hinweis { margin: 8px 0 0; font-size: 11px; color: var(--lm-text-2); }
                    .lm3 #weather-unavailable-note { color: var(--lm-text-2); margin-top: 8px; font-size: 11.5px; line-height: 1.4; }
                    .lm3 .map-network-legend { border-top-color: var(--lm-linie); }
                    .lm3 .map-network-legend-label { color: var(--lm-text-2); }

                    /* ── Detailkasten rechts: Kopf mit Phasen-Streifen statt Verlauf ── */
                    .lm3-detail {
                        flex: 0 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden;
                        background: var(--lm-flaeche); border-radius: var(--lm-r); box-shadow: var(--lm-schatten); border: 1px solid var(--lm-linie);
                    }
                    .lm3-detail[hidden] { display: none; }
                    .lm3-d-kopf {
                        display: flex; align-items: center; gap: 8px; padding: 8px 8px 8px 10px; color: var(--lm-text);
                        background: var(--lm-flaeche); border-bottom: 1px solid var(--lm-linie); box-shadow: inset 0 3px 0 var(--ph, var(--lm-akzent));
                        position: sticky; top: 0; z-index: 1;
                    }
                    .lm3-d-logo { height: 34px; min-width: 56px; max-width: 132px; padding: 3px 8px; border-radius: 7px; background: #fff; box-shadow: inset 0 0 0 1px rgba(16,28,46,.08); display: flex; align-items: center; justify-content: center; flex: 0 0 auto; }
                    .lm3-d-logo img { max-height: 28px; max-width: 116px; object-fit: contain; display: block; }
                    .lm3-d-cs { font-size: 14px; font-weight: 750; letter-spacing: .2px; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1 1 auto;
                        border: 0; padding: 0; background: none; color: inherit; text-align: left; cursor: default; }
                    /* Eingeklappt: nur die Kopfzeile, Rufzeichen klappt wieder auf */
                    .lm3-detail.ist-klein > :not(.lm3-d-kopf) { display: none !important; }
                    .lm3-detail.ist-klein .lm3-d-kopf { border-bottom: 0; }
                    .lm3-detail.ist-klein .lm3-d-cs { cursor: pointer; }
                    .lm3-detail.ist-klein .lm3-d-cs::after { content: ' ▾'; opacity: .6; }
                    .lm3-zu { flex: 0 0 auto; width: 26px; height: 26px; border-radius: 7px; border: 0; background: transparent; color: var(--lm-text-2); cursor: pointer; font-size: 16px; line-height: 1; }
                    .lm3-zu:hover { background: var(--lm-zeile-hover); color: var(--lm-text); }
                    .lm3-d-route { display: flex; align-items: center; padding: 10px 12px; }
                    .lm3-d-ap { flex: 1 1 0; min-width: 0; text-align: center; }
                    .lm3-d-icao { font-size: 19px; font-weight: 800; letter-spacing: .5px; line-height: 1; color: var(--lm-text); }
                    .lm3-d-name { font-size: 9.5px; font-weight: 500; text-transform: uppercase; letter-spacing: .03em; color: var(--lm-text-2); margin-top: 4px; line-height: 1.25; overflow-wrap: anywhere; }
                    .lm3-d-mitte { flex: 0 0 auto; padding: 0 6px; text-align: center; color: var(--ph, var(--lm-text-2)); font-size: 15px; }
                    .lm3-d-mitte small { display: block; font-size: 10px; font-weight: 600; color: var(--lm-text-2); }
                    .lm3-d-raster { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 10px; padding: 8px 12px 10px; margin: 0; border-top: 1px solid var(--lm-linie); }
                    .lm3-d-raster > div { min-width: 0; }
                    .lm3-d-raster dt { font-size: 9px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--lm-text-2); margin: 0 0 1px; }
                    .lm3-d-raster dd { font-size: 12.5px; font-weight: 650; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                    .lm3-d-breit { grid-column: 1 / -1; }
                    /* Crew (Shared Cockpit): langer Text bricht um, statt PF/PM abzuschneiden. */
                    .lm3-d-raster .lm3-d-umbruch dd { white-space: normal; overflow-wrap: anywhere; }
                    .lm3-balken { height: 4px; border-radius: 2px; background: var(--lm-linie); margin-top: 4px; overflow: hidden; }
                    .lm3-balken i { display: block; height: 100%; background: var(--ph, #10b981); border-radius: 2px; }
                    .lm3-d-mehr { border-top: 1px solid var(--lm-linie); padding: 0 12px; }
                    .lm3-d-mehr summary { cursor: pointer; padding: 6px 0; font-size: 11px; font-weight: 600; color: var(--lm-text-2); }
                    .lm3-d-mehr .lm3-d-raster { padding: 0 0 8px; border-top: 0; }
                    .lm3-badges { display: flex; flex-wrap: wrap; gap: 4px; padding-bottom: 8px; }
                    .lm3-badge { font-size: 10px; font-weight: 600; padding: 1px 6px; border-radius: 5px; border: 1px solid var(--lm-linie); color: var(--lm-text-2); }
                    .lm3-badge.ist-an { background: rgba(16,185,129,.14); border-color: transparent; color: #059669; }
                    .lm3.ist-dunkel .lm3-badge.ist-an { color: #34d399; }
                    .lm3-flag { display: inline-block; margin: 6px 12px 0; padding: 2px 8px; border-radius: 5px; background: #ef4444; color: #fff; font-size: 10.5px; font-weight: 800; }
                    .lm3-d-fuss { display: flex; align-items: center; gap: 8px; padding: 7px 12px; border-top: 1px solid var(--lm-linie); font-size: 11px; color: var(--lm-text-2); }
                    .lm3-d-fuss .lm3-pille { font-size: 11px; }
                    .lm3-d-fuss .lm3-weit { margin-left: auto; }
                    .lm3-d-link { color: var(--lm-text); font-weight: 650; text-decoration: none; white-space: nowrap; }
                    .lm3-d-link:hover { text-decoration: underline; }
                    .lm3-knopf { border: 1px solid var(--lm-linie); background: var(--lm-flaeche-2); color: var(--lm-text); border-radius: 7px; padding: 2px 8px; cursor: pointer; font-size: 11px; font-weight: 600; white-space: nowrap; }
                    .lm3-knopf.active { background: var(--lm-akzent); border-color: var(--lm-akzent); color: var(--lm-akzent-text); }

                    /* ── Leaflet im Widget ── */
                    .lm3 .leaflet-control-zoom { border: 1px solid var(--lm-linie) !important; border-radius: var(--lm-r) !important; box-shadow: var(--lm-schatten) !important; overflow: hidden; background: var(--lm-flaeche); padding: 3px; }
                    .lm3 .leaflet-control-zoom a { width: 30px !important; height: 30px !important; line-height: 30px !important; border: 0 !important; border-radius: 8px !important; background: transparent; color: var(--lm-text-2); font-weight: 500; }
                    .lm3 .leaflet-control-zoom a:hover { background: var(--lm-zeile-hover); color: var(--lm-text); }
                    .lm3 .leaflet-control-zoom a.leaflet-disabled { opacity: .35; background: transparent; }
                    .lm3 .leaflet-top.leaflet-left .leaflet-control { margin: calc(var(--lm-rand) + var(--lm-oben-frei, 0px)) 0 0 var(--lm-rand); }
                    .lm3 .leaflet-control-attribution { font-size: 10px; line-height: 16px; border-radius: 6px 0 0 0; }
                    .lm3.ist-dunkel .leaflet-control-attribution { background: rgba(20,27,39,.8); color: #8d9bae; }
                    .lm3.ist-dunkel .leaflet-control-attribution a { color: #a9c3e0; }
                    /* Popups (eigene und VATSIM/IVAO) im gleichen Stil, auch dunkel */
                    .lm3 .leaflet-popup-content-wrapper { border-radius: var(--lm-r); box-shadow: var(--lm-schatten); padding: 0; }
                    .lm3.ist-dunkel .leaflet-popup-content-wrapper, .lm3.ist-dunkel .leaflet-popup-tip { background: #18202d; color: var(--lm-text); }
                    .lm3.ist-dunkel .leaflet-container a.leaflet-popup-close-button { color: var(--lm-text-2); }

                    /* ── Flugzeugsymbole: Silhouette nach Klasse, Fuellung = Phase ── */
                    .lm3-marker { background: none; border: 0; }
                    .lm3-flieger { position: absolute; left: 0; top: 0; display: block; transform-origin: 50% 50%; }
                    .lm3-flieger svg { display: block; width: 100%; height: 100%; overflow: visible; }
                    /* Fuellung und Kontur am <svg>: in den Inhalt von <use> greifen keine
                       Selektoren, nur geerbte Werte. */
                    .lm3-flieger svg { fill: var(--ph); stroke: #0b1f3a; stroke-linejoin: round; paint-order: stroke; }
                    .lm3[data-grundkarte="dark"] .lm3-flieger svg, .lm3[data-grundkarte="satellite"] .lm3-flieger svg { stroke: #f1f5f9; }
                    .lm3-marker.ist-offline .lm3-flieger { opacity: .5; }
                    .lm3-ring { position: absolute; border-radius: 50%; border: 2px solid var(--lm-gold); box-shadow: 0 0 0 2px rgba(11,31,58,.35); pointer-events: none; }
                    .lm3 .lm3-verdeckt { visibility: hidden !important; pointer-events: none !important; }
                    .lm3 .lm3-verdeckt * { visibility: hidden !important; }
                    .lm3-mehr {
                        position: absolute; right: -2px; top: -2px; min-width: 16px; height: 16px; padding: 0 4px; border-radius: 8px;
                        background: var(--lm-gold); color: #0b1f3a; border: 1px solid #0b1f3a;
                        font-size: 9.5px; font-weight: 800; line-height: 14px; text-align: center; cursor: zoom-in; pointer-events: auto;
                    }
                    .lm3-mlabel {
                        position: absolute; left: 50%; transform: translateX(-50%);
                        padding: 1px 6px; border-radius: 5px; background: rgba(11,31,58,.88); color: #fff;
                        font-size: 10.5px; font-weight: 700; white-space: nowrap; pointer-events: none;
                    }
                    .lm3-netz-flieger svg { display: block; overflow: visible; }
                    .lm3-netz-flieger svg { fill: #9aa5b4; stroke: #4b5563; stroke-linejoin: round; paint-order: stroke; }
                    .lm3-netz-flieger.ist-ivao svg { fill: #b9a58c; }
                    .lm3 path.lm3-spur { stroke: #D01722; stroke-opacity: 1; stroke-linecap: round; stroke-linejoin: round; }
                    .lm3 path.lm3-spur-schatten { stroke: #ffffff; stroke-opacity: .85; stroke-linecap: round; stroke-linejoin: round; }
                    .lm3 path.lm3-route { stroke: #0B1F3A; stroke-opacity: .55; }
                    .lm3[data-grundkarte="dark"] path.lm3-route, .lm3[data-grundkarte="satellite"] path.lm3-route { stroke: #8FB4D6; stroke-opacity: .8; }
                    .lm3[data-grundkarte="dark"] path.lm3-spur-schatten { stroke: #0B1F3A; }


                    /* ── schmal (< 760 px Widget-Breite): eine Spalte, Blatt unten ── */
                    .lm3--schmal { --lm-unten: 22px; }
                    .lm3--schmal .lm3-ui { display: flex; flex-direction: column; gap: 8px; padding: calc(8px + var(--lm-oben-frei, 0px)) 8px var(--lm-unten) 8px; }
                    .lm3--schmal .lm3-mitte, .lm3--schmal .lm3-rechts { display: contents; }
                    /* display: contents erzeugt keinen Container, deshalb misst hier die ganze Ebene */
                    .lm3--schmal .lm3-ui { container-type: inline-size; container-name: lmmitte; }
                    .lm3--schmal .lm3-mitte { container-type: normal; container-name: none; }
                    /* Werkzeuge rechts neben dem Zoom, nicht darueber; der Abstand darunter
                       haelt die Zeile so hoch wie der Zoom (72 px), damit nichts Folgendes
                       (Kasten, Tafel) an ihn heranwaechst. */
                    .lm3--schmal .lm3-werkzeuge { order: 1; align-self: flex-end; margin: 0 0 30px var(--lm-zoom); }
                    .lm3--schmal .lm3-box { order: 2; margin-left: var(--lm-zoom); flex: 0 1 auto; }
                    .lm3--schmal .lm3-ui::after { content: ''; order: 3; flex: 1 1 0; min-height: 0; }
                    .lm3--schmal .lm3-tafel { order: 4; width: 100%; flex: 0 1 auto; }
                    .lm3--schmal .lm3-detail { order: 5; flex: 0 1 auto; max-height: 58%; }
                    .lm3--schmal .lm3-zeilen { max-height: none; }
                    .lm3--schmal .lm3-unten .lm3-zeilen { max-height: none; }
                    .lm3--schmal.ohne-tafel-mobil .lm3-tafel { display: none; }
                    /* VATSIM/IVAO-Popups dunkel (Grundstil weiter unten, uebernommen) */
                    .lm3.ist-dunkel .vatsim-popup-header { background: rgba(255,255,255,.04); border-bottom-color: var(--lm-linie); }
                    .lm3.ist-dunkel .vatsim-popup-callsign, .lm3.ist-dunkel .vatsim-popup-row .value { color: var(--lm-text); }
                    .lm3.ist-dunkel .vatsim-popup-route, .lm3.ist-dunkel .vatsim-popup-row .label { color: var(--lm-text-2); }
                    .lm3.ist-dunkel .vatsim-popup-row { border-bottom-color: var(--lm-linie); }
                    .lm3 .vatsim-popup-header { border-radius: var(--lm-r) var(--lm-r) 0 0; }
                    /* Popup-Bausteine haben feste Hell-Farben im style-Attribut: dunkel umfaerben */
                    .lm3.ist-dunkel .vatsim-popup [style*="color:#1a1a1a"], .lm3.ist-dunkel .vatsim-popup [style*="color:#333"] { color: var(--lm-text) !important; }
                    .lm3.ist-dunkel .vatsim-popup [style*="color:#555"], .lm3.ist-dunkel .vatsim-popup [style*="color:#777"],
                    .lm3.ist-dunkel .vatsim-popup [style*="color:#888"], .lm3.ist-dunkel .vatsim-popup [style*="color:#aaa"],
                    .lm3.ist-dunkel .vatsim-popup [style*="color:#5b6472"] { color: var(--lm-text-2) !important; }
                    .lm3.ist-dunkel .vatsim-popup [style*="background:#f8faff"] { background: rgba(255,255,255,.05) !important; }
                    .lm3.ist-dunkel .vatsim-popup [style*="solid #f0f0f0"], .lm3.ist-dunkel .vatsim-popup [style*="solid #eee"] { border-bottom-color: var(--lm-linie) !important; }
                    .lm3.ist-dunkel .vatsim-popup [style*="dashed #"] { border-top-color: var(--lm-linie) !important; }
                    /* ── uebernommen: Wetterebenen, Netz-Legende, VATSIM/IVAO-Popups ── */
                    /* Wolken kommen weiss: auf hellen Karten unsichtbar, dort grau abdunkeln */
                    .lm3:not([data-grundkarte="dark"]):not([data-grundkarte="satellite"]) .owm-clouds-layer { filter: brightness(.5); }
                    .lm3:not([data-grundkarte="dark"]):not([data-grundkarte="satellite"]) .owm-precip-layer { filter: brightness(.8) saturate(1.6); }
                    .lm3[data-grundkarte="dark"] .owm-precip-layer { filter: brightness(1.35); }

                    .map-network-legend {
                        margin-top: 8px;
                        padding-top: 8px;
                        border-top: 1px solid #e0e0e0;
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 3px 8px;
                    }

                    .map-network-legend-item {
                        display: flex;
                        align-items: center;
                        gap: 5px;
                    }

                    .map-network-legend-label {
                        font-size: 10px;
                        color: #666;
                    }

                    .map-network-legend-badge {
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        width: 14px;
                        height: 14px;
                        border-radius: 3px;
                        color: #fff;
                        font-size: 8px;
                        font-weight: 800;
                        flex-shrink: 0;
                    }

                    .map-network-legend-badge-delivery {
                        background: #3498db;
                    }

                    .map-network-legend-badge-ground {
                        background: #e67e22;
                    }

                    .map-network-legend-badge-tower {
                        background: #e74c3c;
                    }

                    .map-network-legend-badge-appatis {
                        width: 20px;
                        height: 14px;
                        background: #27ae60;
                        font-weight: 900;
                    }

                    .map-network-legend-ai-suffix {
                        font-style: italic;
                        font-size: 9px;
                    }

                    .map-network-legend-badge-center {
                        background: #1abc9c;
                    }

                    .map-network-legend-badge-atis {
                        border-radius: 50%;
                        background: #5dade2;
                        font-style: italic;
                        font-weight: 900;
                    }

                    .bp-progress-bar-fill {
                        width: 0%;
                    }

                    .vatsim-stats {
                        margin-top: 6px;
                        font-size: 11px;
                        color: #888;
                        text-align: center;
                        line-height: 1.6;
                    }

                    .vatsim-ac-icon {
                        width: 26px; height: 26px;
                        display: flex; align-items: center; justify-content: center;
                        filter: drop-shadow(0 1px 3px rgba(0,0,0,0.5));
                    }

                    .vatsim-ctrl-icon {
                        width: 22px; height: 22px;
                        border-radius: 50%;
                        border: 2px solid rgba(255,255,255,0.85);
                        display: flex; align-items: center; justify-content: center;
                        font-size: 9px; font-weight: 700; color: #fff;
                        box-shadow: 0 1px 4px rgba(0,0,0,0.4);
                    }

                    .vatsim-popup {
                        min-width: 220px;
                        font-size: 13px;
                        line-height: 1.5;
                        padding: 0;
                    }

                    .leaflet-popup-content {
                        margin: 0 !important;
                        overflow: hidden;
                        border-radius: 8px;
                    }

                    .vatsim-airport-marker {
                        overflow: visible !important;
                        background: transparent !important;
                        border: none !important;
                    }

                    .vatsim-popup-header {
                        background: #f8f9fa;
                        border-bottom: 1px solid #eee;
                        padding: 10px 14px 8px;
                        text-align: center;
                    }

                    .vatsim-popup-callsign {
                        font-size: 17px;
                        font-weight: 800;
                        letter-spacing: 1.5px;
                        color: #1a1a1a;
                    }

                    .vatsim-popup-route {
                        font-size: 13px;
                        color: #555;
                        margin-top: 2px;
                        letter-spacing: 0.5px;
                    }

                    .vatsim-popup-body {
                        padding: 10px 14px 12px;
                        max-height: 60vh;
                        overflow-y: auto;
                    }

                    .vatsim-popup-row {
                        display: flex;
                        justify-content: space-between;
                        padding: 2px 0;
                        border-bottom: 1px solid #f5f5f5;
                    }

                    .vatsim-popup-row:last-child { border-bottom: none; }
                    .vatsim-popup-row .label { color: #999; font-size: 12px; }
                    .vatsim-popup-row .value { font-weight: 600; color: #1a1a1a; font-size: 12px; }

                    .vatsim-ctrl-badge {
                        display: inline-block;
                        padding: 1px 8px;
                        border-radius: 999px;
                        font-size: 11px;
                        font-weight: 600;
                        color: #fff;
                        margin-top: 4px;
                    }
                </style>

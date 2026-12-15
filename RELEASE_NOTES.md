## v5.4.0 - Weather layers repaired, detailed view (option)

Release date: 2026-12-15

---

## English

### Fixed

* **Clouds, wind, temperature, pressure and “combined” load again.** The map requested all tiles at once. If your web server limits requests, some were rejected, and after three errors the layer switched itself off (“layer unavailable (tile errors)”). The map now loads a few tiles at a time, needs about a third of the requests, waits when throttled and fetches the rest. No layer switches itself off for good any more.
* **Weather tiles are really cached now**, also when the phpVMS cache is switched off. While OpenWeatherMap does not answer, a tile up to 3 hours old helps out.
* **No wrong layer any more.** When pressure failed, the map silently showed precipitation or clouds. A rejected key is now reported as a rejected key.
* “Combined” switches off on the second click. Weather is drawn below aircraft and ATC.

### Added

* **New controller windows (VATSIM and IVAO), for everyone.** Click a tower, ATIS or sector: the frequency is now large on the right, with the full ATIS text below and a proper dark mode. The window stays open when the map refreshes.
* **Detailed view (new option, off by default).** Only with the flights list below the map. Large rows with big airline logos and a second line (airline, airport names, registration, vertical speed, Mach, simulator). Planned flights also show aircraft, distance, flight time and arrival. Above the table a wide flight panel always shows every live value without a click: the selected flight, else your own, else a running one. That flight is also highlighted in the table. The aircraft is shown by its full name ("Concorde" instead of CONC). The tabs switch panel and list together: under "Planned" the panel shows a planned flight. The running flight in the panel is marked on the map from the start.

### Update from 5.x (FTP, no SSH)

1. Upload the new `LiveMap/` as `<phpvms>/modules/LiveMap_new/`, rename the old `modules/LiveMap` to `LiveMap_old`, then `LiveMap_new` to `LiveMap`.
2. The theme file `live_map.blade.php` stays as it is.
3. Admin → Maintenance → *Clear all caches*.
4. Optional: Admin → LiveMap → *Detailed view*.
5. Delete `modules/LiveMap_old` once the site works.

Install ZIP attached: `LiveMap-full-package-v5.4.0.zip`.

---

## Deutsch

### Behoben

* **Wolken, Wind, Temperatur, Luftdruck und „Kombiniert“ laden wieder.** Die Karte forderte alle Kacheln auf einmal an. Begrenzt euer Webserver die Anfragen, wurde ein Teil abgewiesen, und nach drei Fehlern schaltete sich die Ebene ab („layer unavailable (tile errors)“). Jetzt lädt die Karte wenige Kacheln gleichzeitig, braucht rund ein Drittel der Abrufe, wartet bei einer Bremse und holt den Rest nach. Keine Ebene schaltet sich mehr dauerhaft ab.
* **Wetterkacheln werden jetzt wirklich zwischengespeichert**, auch bei abgeschaltetem phpVMS-Cache. Antwortet OpenWeatherMap nicht, hilft eine bis zu 3 Stunden alte Kachel aus.
* **Keine falsche Ebene mehr.** Schlug Luftdruck fehl, zeigte die Karte still Niederschlag oder Wolken. Ein abgelehnter Schlüssel wird jetzt auch so gemeldet.
* „Kombiniert“ schaltet beim zweiten Klick wieder aus. Das Wetter liegt unter Flugzeugen und Lotsen.

### Neu

* **Neue Lotsen-Fenster (VATSIM und IVAO), für alle.** Klick auf Tower, ATIS oder Sektor: Die Frequenz steht jetzt groß rechts, darunter der ganze ATIS-Text, auch im dunklen Design gut lesbar. Das Fenster bleibt offen, wenn sich die Karte aktualisiert.
* **Ausführliche Ansicht (neuer Schalter „Detailed view“, Standard aus).** Nur mit der Flugliste unter der Karte. Große Zeilen mit großen Airline-Logos und einer zweiten Zeile (Airline, Flughafennamen, Kennzeichen, Steigrate, Mach, Simulator). Geplante Flüge zeigen zusätzlich Flugzeug, Strecke, Flugzeit und Ankunft. Über der Tabelle zeigt eine breite Flugkachel ohne Klick immer alle Live-Werte: den gewählten Flug, sonst den eigenen, sonst einen laufenden. Dieser Flug ist auch in der Tabelle markiert. Das Flugzeug steht mit vollem Namen da („Concorde“ statt CONC). Die Reiter schalten Kachel und Liste gemeinsam um: Unter „Geplant“ zeigt die Kachel einen geplanten Flug. Der laufende Flug in der Kachel ist von Anfang an auch auf der Karte markiert.

### Update von 5.x (FTP, ohne SSH)

1. Das neue `LiveMap/` als `<phpvms>/modules/LiveMap_new/` hochladen, das alte `modules/LiveMap` in `LiveMap_old` umbenennen, dann `LiveMap_new` in `LiveMap`.
2. Die Theme-Datei `live_map.blade.php` bleibt, wie sie ist.
3. Admin → Maintenance → *Clear all caches*.
4. Nach Wunsch: Admin → LiveMap → *Detailed view*.
5. `modules/LiveMap_old` löschen, sobald die Seite läuft.

Installations-ZIP im Anhang: `LiveMap-full-package-v5.4.0.zip`.

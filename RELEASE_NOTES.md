## v5.3.1 - Lost flights as offline (option)

Release date: 2026-12-13

---

## English

### Added

* **Mark lost flights as offline (new option, off by default).** Only with the data source *both*. When an AeroACARS pilot's client stops sending live data (for example after a crash or a lost connection), the running PIREP stays on the map so the pilot can rejoin where they left off, but it is now shown as offline (grey, at the end of the board) instead of live.
* **Never marked:** flights from other ACARS, flights in their first 3 minutes, pilots who fly on AeroACARS Live under another callsign, Shared Cockpit crew reports while the host flies live, and nothing at all while AeroACARS Live does not answer.
* **Leave it off** if your pilots do not stream to AeroACARS Live. With the option off no flights are additionally marked offline.

### Changed

* **Board shows “offline” instead of the last phase** for every offline flight, also for flights AeroACARS Live itself reports as offline.

### Update from 5.3.0 or 5.2.x (FTP, no SSH)

1. Upload the new `LiveMap/` as `<phpvms>/modules/LiveMap_new/`, rename the old `modules/LiveMap` to `LiveMap_old`, then `LiveMap_new` to `LiveMap`.
2. The theme file `live_map.blade.php` stays as it is.
3. Admin → Maintenance → *Clear all caches*.
4. Optional: Admin → LiveMap → *Mark lost flights as offline*.

Install ZIP attached: `LiveMap-full-package-v5.3.1.zip`.

---

## Deutsch

### Neu

* **Abgerissene Flüge als offline zeigen (neuer Schalter, Standard aus).** Nur mit der Datenquelle *beide*. Sendet der AeroACARS-Client eines Piloten keine Live-Daten mehr (etwa nach einem Absturz oder Verbindungsabbruch), bleibt der laufende PIREP auf der Karte, damit der Pilot an der Stelle wieder einsteigen kann. Er wird jetzt aber als offline gezeigt (grau, am Ende der Tafel) statt als live.
* **Nie markiert werden:** Flüge mit anderen ACARS, Flüge in ihren ersten 3 Minuten, Piloten, die auf AeroACARS Live unter einem anderen Rufzeichen fliegen, Crew-Berichte im Shared Cockpit, solange der Gastgeber live fliegt, und gar nichts, solange AeroACARS Live nicht antwortet.
* **Ausgeschaltet lassen**, wenn eure Piloten nicht an AeroACARS Live senden. Mit ausgeschaltetem Schalter werden keine Flüge zusätzlich als offline markiert.

### Geändert

* **Die Tafel zeigt „offline“ statt der letzten Phase** bei jedem Offline-Flug, auch bei Flügen, die AeroACARS Live selbst als offline meldet.

### Aktualisieren von 5.3.0 oder 5.2.x (FTP, ohne SSH)

1. Das neue `LiveMap/` als `<phpvms>/modules/LiveMap_new/` hochladen, das alte `modules/LiveMap` in `LiveMap_old` umbenennen, dann `LiveMap_new` in `LiveMap`.
2. Die Theme-Datei `live_map.blade.php` bleibt, wie sie ist.
3. Admin → Maintenance → *Clear all caches*.
4. Nach Wunsch: Admin → LiveMap → *Mark lost flights as offline* einschalten.

Installations-ZIP im Anhang: `LiveMap-full-package-v5.3.1.zip`.

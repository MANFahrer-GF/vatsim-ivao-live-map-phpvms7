## v5.4.1 - AeroACARS Live for partner airlines

Release date: 2026-12-19

---

## English

### Changed

* **AeroACARS Live and Both now also work for partner airlines.** Airlines that fly with AeroACARS create their own read key in AeroACARS Live under *Admin → My airline*. That key only shows the flights of that airline. The admin help texts say so instead of "German Sky Group only". The map code is unchanged.
* **Less personal data in the page source.** The public map's page source only contains the short form of pilot names ("Thomas K."), no longer the full name.

### Using AeroACARS Live as a partner airline

1. In AeroACARS Live under *Admin → My airline*, click *Create key* (the key is shown only once).
2. In phpVMS: Admin → Live Map. Choose *AeroACARS Live* (or *Both*) as source, paste the key, set your AeroACARS airline code as *VA prefix*, save.

### Update from 5.x (FTP, no SSH)

1. Upload the new `LiveMap/` as `<phpvms>/modules/LiveMap_new/`, rename the old `modules/LiveMap` to `LiveMap_old`, then `LiveMap_new` to `LiveMap`.
2. The theme file `live_map.blade.php` stays as it is.
3. Admin → Maintenance → *Clear all caches*.
4. Delete `modules/LiveMap_old` once the site works.

Install ZIP attached: `LiveMap-full-package-v5.4.1.zip`.

**Full changelog:** https://github.com/MANFahrer-GF/vatsim-ivao-live-map-phpvms7/compare/v5.4.0...v5.4.1

---

## Deutsch

### Geändert

* **AeroACARS Live und Beide funktionieren jetzt auch für Partner-Airlines.** Airlines, die mit AeroACARS fliegen, erzeugen ihren eigenen Lese-Schlüssel in AeroACARS Live unter *Admin → Meine Airline*. Dieser Schlüssel zeigt nur die Flüge dieser Airline. Die Hilfetexte im Admin sagen das jetzt statt „German Sky Group only“. Am Code der Karte ändert sich nichts.
* **Weniger persönliche Daten im Quelltext.** Im Quelltext der öffentlichen Karte steht nur noch die Kurzform der Pilotennamen („Thomas K.“), nicht mehr der volle Name.

### AeroACARS Live als Partner-Airline nutzen

1. In AeroACARS Live unter *Admin → Meine Airline* auf *Schlüssel erzeugen* klicken (der Schlüssel wird nur einmal angezeigt).
2. In phpVMS: Admin → Live Map. Als Quelle *AeroACARS Live* (oder *Both*) wählen, den Schlüssel einfügen, als *VA prefix* die eigene AeroACARS-Kennung eintragen, speichern.

### Update von 5.x (FTP, ohne SSH)

1. Das neue `LiveMap/` als `<phpvms>/modules/LiveMap_new/` hochladen, das alte `modules/LiveMap` in `LiveMap_old` umbenennen, dann `LiveMap_new` in `LiveMap`.
2. Die Theme-Datei `live_map.blade.php` bleibt, wie sie ist.
3. Admin → Maintenance → *Clear all caches*.
4. `modules/LiveMap_old` löschen, sobald die Seite läuft.

Installations-ZIP im Anhang: `LiveMap-full-package-v5.4.1.zip`.

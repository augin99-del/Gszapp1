# Testbericht 390 – Geo-Grid mit automatischer Messung (30.11.2026)

**Umgebung:** lokal, PHP 8.3, MariaDB 10.11, Chromium (Playwright). Nur leere `gsz_test_*`-Datenbanken und
synthetische Daten. **Kein einziger Aufruf an DataForSEO.** Alle Messungen kommen von einem nachgestellten Anbieter
(`tests/dev/seo_fake.php`) bzw. einem nachgestellten HTTP-Transport mit erfundenen Antworten. Die Kartenkacheln
werden im Browser-Test lokal nachgestellt; jeder andere externe Aufruf lässt den Test scheitern.

**Nicht geprüft:** STRATO, echtes DataForSEO-Konto, echte Google-Maps-Ergebnisse, echte Geräte (iPhone/iPad/Mac).

## Gesamtlauf

| Lauf | Ergebnis |
|---|---|
| `tests/run_php_suites.sh` | **52 von 52 bestanden** |
| `tests/run_browser_suites.sh` | **24 von 24 bestanden** (inkl. Einrichtung leer/320/370, golive, alle Oberflächen-Suiten) |

## Neue bzw. geänderte Tests

| Test | Prüfungen | Inhalt |
|---|---|---|
| `test_seo_grid.php` | 57 | siehe Aufschlüsselung unten |
| `test_migrate_390.php` | 17 | siehe Aufschlüsselung unten |
| `test_seo_browser.cjs` | 33 | siehe Aufschlüsselung unten |
| `test_final_browser.cjs` | 25 | an die neue Seite angepasst; prüft weiter Import, Raster, Top-3-Anteil, Wochenvergleich, Escaping der Quelle und CSV-Export |
| `test_golive_browser.cjs` | 48 | unabhängig vom Wochentag; scheiterte vorher montags, weil der Wochenvorschlag die Reinigung auf Dienstag legt |
| `test_final_upgrade.php` [340/360/370] | 92/98/97 | geschütztes Update jetzt bis 390 |
| `test_setup_schema` [0…370] | – | Schemaerkennung bis Ziel 390 |
| `test_installation_database` / `test_waste_connections` | – | Neuinstallation: 67 Tabellen, Schema 390 |

`test_seo_grid.php` prüft:
- Raster: 7 × 7 zentriert, je 1000 m in beide Richtungen (Längengrad mit cos(Breite) korrigiert), 121 Punkte als
  Höchstgrenze; gerade Zahlen, zu viele Punkte und zu kleiner Abstand werden abgelehnt.
- Einrichtung mit 196 Abfragen ≈ 0,12 $.
- Messung anlegen und abholen in 60er-Paketen, Status wartet → vollständig.
- Zuordnung nur über place_id/cid:
  - Gleicher Name mit anderer Kennung zählt nicht als eigener Betrieb.
  - cid allein reicht.
  - Ohne bestätigten eigenen Eintrag gilt überall Position 0.
- „Das bin ich“ wertet alle Messungen neu aus, „die 3 davor“ werden ermittelt, Wettbewerber ohne eigenen Eintrag.
- Rhythmus und Planungsschlüssel: kein doppeltes Anlegen.
- Nach 24 Stunden wird ein offener Lauf „teilweise“.
- Kostenbremse: nichts angelegt, neuer Monat wieder frei.
- Abgelehnte Anmeldung: Läufe fehlgeschlagen, Schutzschaltung aktiv, keine weiteren Aufrufe, Automatik stoppt.
- Drosselung: zweiter Aufruf innerhalb von 10 Minuten wird übersprungen.
- DataForSEO-Format:
  - `location_coordinate` „51.9069300,8.3785400,14z“, `language_code` de, `depth` 20, höchstens 100 Aufgaben je POST;
  - Anzeigen und ungültige IDs werden ignoriert;
  - 401 bzw. Guthaben-Fehler bzw. Zeitüberschreitung werden sauber behandelt, ohne Zugangsdaten in der Meldung.
- CSV-Import funktioniert weiter.

`test_migrate_390.php` prüft:
- Stand 380 (62 Tabellen) wird als „Update auf 390“ erkannt.
- Update über die geschützte Update-Funktion ohne Server-Freigabe, mit Pflicht-Sicherung.
- 67 Tabellen; neue Textspalten in utf8mb4.
- Importierte Messungen unverändert und als `provider=import` gekennzeichnet.
- Monatsgrenze 2000.
- Wiederholung ohne Wirkung; strenge Schemaprüfung meldet „aktuell 390“; Audit-Kette gültig.

`test_seo_browser.cjs` prüft:
- Kennzahl mit Datum; keine alten Warntexte; keine IDs oder Koordinaten in der Hauptansicht.
- Suchbegriffs-Umschalter.
- „Welcher Eintrag bist du?“ mit Suche und „Das bin ich“; danach Anteil > 0 und Vergleich zur Vormessung.
- Karte:
  - 49 Punkte und OSM-Quellenhinweis;
  - Antippen zeigt Position bzw. „nicht unter den ersten 20“ plus die 3 davor;
  - Rückfall-Raster ohne Kacheln.
- Wettbewerber, Verlauf, Kostenanzeige; Knopf gesperrt ohne Zugang.
- Erweitert: Monatsgrenze, CSV-Vorlage, Keyword für Import.
- Verbindungen-Abschnitt und Systemstatus-Zeile.
- Breiten 390/820/1180/1440 ohne seitliches Scrollen.

## Gefundene und behobene Fehler während der Entwicklung

- Fälligkeit und 24-h-Abschluss rechneten mit dem Anlegezeitpunkt statt mit dem Messzeitpunkt.
- `seo_grid.php` setzte `gszAudit` voraus, ohne `platform.php` zu laden. Außerhalb der Weboberfläche führte das zu
  einem Fehler.
- „Das bin ich“ zeigte nur 12 Betriebe; der eigene Eintrag konnte fehlen. Jetzt sind es 30, dazu ein Suchfeld.
- Importierte Altmessungen waren auf der neuen Seite nicht mehr ansehbar. Sie stehen jetzt unter „Erweitert“, mit
  Raster und Wochenvergleich.
- Test-Infrastruktur: Die Anmeldesperre aus früheren Läufen blockierte die Update-Varianten. Der Runner setzt sie
  jetzt vorher zurück.

## Screenshots

Lokal in Chromium (390/820/1180/1440, Rückfall bei 390, „Das bin ich“). Als Belege gedacht, nicht als Gerätetest.
Sie liegen dem PR nicht bei.

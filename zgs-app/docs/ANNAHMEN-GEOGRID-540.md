# Annahmen und Fakten – Geo-Grid, Schema 540 (Stand 30.11.2026)

Getrennt nach **belegt** (mit Quelle), **nicht belegt / Annahme** und **eigene Entscheidung**. Nichts davon ist auf
STRATO oder gegen das echte DataForSEO-Konto geprüft (siehe OFFENE-PUNKTE.md).

## Nummer: 540 statt 390

- Ursprünglich als „390“ gegen `main` gebaut (Pull Request #4, Marker `390_geogrid`). Auf diesem Zweig ist 390 die
  Merkliste (`390_notizen`) und der Server steht bei 530.
- Deshalb hier als **540** (`540_geogrid`, setzt `530_firma` voraus). Inhalt und Tabellen sind gleich.
- Der Automatik-Schlüssel `seo` gehört auf diesem Zweig der Search Console. Das Geo-Grid nutzt `geogrid`.
- Das 390-Paket darf nicht auf einen Server mit Stand über 380 kopiert werden (Fehler `GSZ_SCHEMA_UNKNOWN_MARKER`).

## DataForSEO – Google Maps SERP API

Die Recherche lief über Suchergebnis-Auszüge der offiziellen Seiten. Die Seiten docs.dataforseo.com und dataforseo.com
selbst waren aus der Entwicklungsumgebung nicht abrufbar (Netzwerk gesperrt). Deshalb gilt alles hier bis zur ersten
echten Messung als **vorläufig**.

| Punkt | Stand | Quelle / Begründung |
|---|---|---|
| `task_post` POST `/v3/serp/google/maps/task_post`, höchstens 100 Aufgaben je POST (sonst 40006), Basic Auth | vom Auftraggeber geprüft | Auftrag |
| `location_coordinate` = `"Breite,Länge,Zoomz"`, z. B. `"52.6178549,-155.352142,20z"`, höchstens 7 Nachkommastellen; Zoom 3z–21z, Standard 17z | aus Doku-Auszug | docs.dataforseo.com/v3/serp/google/maps/task_post/ |
| Sprache über `language_code` = `de`; ohne `location_code`/`location_name`, weil die Koordinate den Ort vorgibt | aus Doku-Auszug; „nur Koordinate genügt“ ist **Annahme** | ebd. |
| Gerät/OS: nicht gesetzt (Standard desktop) | **nicht belegt** (erlaubte Werte nicht einsehbar) | – |
| `tasks_ready` GET `/v3/serp/google/maps/tasks_ready` → `tasks[].result[].id`, kostenlos | aus Doku-Auszug | docs.dataforseo.com/v3/serp/google/maps/tasks_ready/ |
| `task_get` GET `/v3/serp/google/maps/task_get/advanced/{id}` → `tasks[].status_code`, `tasks[].result[].items[]` | aus Doku-Auszug | docs.dataforseo.com/v3/serp/google/maps/task_get/advanced/ |
| Feldnamen je Eintrag: `type` („maps_search“), `rank_group`, `rank_absolute`, `title`, `place_id`, `cid`, `rating.value`, `rating.votes_count` | aus Beispielen, vollständige Feldtabelle **nicht eingesehen** | dataforseo.com Help-Center, Live-Beispiele |
| Statuscodes: 20000 ok, 20100 angelegt, 40100 Anmeldung abgelehnt, 40200/40210 Guthaben, 40601/40602 noch in Arbeit | aus Doku-Auszug | docs.dataforseo.com/v3/appendix/errors/ |
| Kostenloser Test: GET `/v3/appendix/user_data`, Guthaben in `tasks[0].result[0].money.balance` | aus Doku-Auszug; Feldname vorläufig | docs.dataforseo.com/v3/appendix/user_data/ |
| Preis Standard-Warteschlange 0,0006 USD je Abfrage bis 100 Ergebnisse | vom Auftraggeber geprüft | Auftrag; Preisseite |
| Ergebnisse 30 Tage über `task_get` abrufbar | aus Doku-Auszug | ebd. |

Umgang mit den Unsicherheiten im Code:
- Unbekannte Felder führen zu „nicht gefunden“, nicht zu falschen Positionen.
- Bezahlte Einträge (`type` ≠ `maps_search`) werden ignoriert.
- Aufgaben, die nach 30 Minuten nicht in `tasks_ready` stehen, werden direkt abgefragt.
- Nach 24 Stunden wird ein Lauf abgeschlossen.

## Eigene Entscheidungen (in der Oberfläche änderbar)

- **Messtiefe 20** (`depth`): Kostet gleich viel wie 100, speichert aber weniger. Position 0 bedeutet
  „nicht unter den ersten 20“.
- **Zoom 14** je Messpunkt. Faustregel Web Mercator: m/px ≈ 156543 × cos(Breite) / 2^Zoom. In Gütersloh
  (51,9°) ergibt Zoom 14 etwa 5,9 m/px, also bei einem typischen Maps-Fenster von rund 1000 px etwa 6 km Breite.
  Das passt zu einem Raster von 7 × 1 km. Ob DataForSEO den Zoom genau so umsetzt, ist **nicht belegt**. Abgleich
  von Hand (siehe offene Punkte).
- **Raster:** Punkte je Seite ungerade (3–11), höchstens 121 Punkte, Abstand 100–10.000 m.
  Breitengrad-Abstand = Abstand / 111.320 m, Längengrad-Abstand = Abstand / (111.320 m × cos(Breite)).
- **Mittelpunkt nur als Koordinate:** Eine Adresssuche bräuchte einen Geocoding-Dienst, der kostenpflichtig wäre
  oder eigene Nutzungsbedingungen hat. Deshalb die Anleitung „In Google Maps lange auf den Standort tippen“.
- **Suchbegriffe:** „Schlüsseldienst“, „Schlüsselnotdienst“, „Türöffnung“, „Hausmeisterservice“, ohne Ortszusatz.
  Sie werden in `seo_keywords` mit dem Gebiet „Geo-Grid“ gespeichert, weil die Spalte `location` Pflicht ist.
- **Rhythmus:**
  - wöchentlich = frühestens nach 6 Tagen, damit der Wochentag nicht wandert; 14-täglich, monatlich, aus.
  - Planungsschlüssel je Kalenderwoche, Doppelwoche bzw. Monat (Europe/Berlin).
  - Gemessen wird nur, wenn die Zentrale geöffnet wird (kein Cronjob). Wurde sie wochenlang nicht geöffnet, gibt es
    beim nächsten Öffnen eine Messung, ausgefallene Wochen werden nicht nachgeholt.
- **Kostenbremse:**
  - Monatsgrenze 2000 Abfragen. Verbrauch je Kalendermonat (Europe/Berlin), gezählt sind nur angenommene Aufgaben.
  - Kosten = Abfragen × 0,0006 $.
  - Vorgabe 49 × 4 = 196 Abfragen ≈ 0,12 $ je Messung, wöchentlich etwa 0,50 $ im Monat.
- **Doppel-Schutz:**
  - `GET_LOCK` während des Anlegens
  - höchstens ein offener Lauf je Gebiet
  - eindeutiger Index (Planungsschlüssel, Suchbegriff)
  - „Jetzt messen“ mit Schlüssel je Gebiet und Minute
- **Automatik ohne Cronjob:** Auftrag `geogrid` in `automation_state`. Er läuft beim Öffnen von „Heute“ und der SEO-Seite,
  höchstens alle 10 Minuten. Er holt höchstens 60 fertige Aufgaben je Durchlauf ab, parallel über `curl_multi`,
  mit 8 s Verbindungs- und 25 s Gesamtzeitlimit.
- **Schutzschaltung** wie beim Postfach:
  - Lehnt DataForSEO die Anmeldung ab (401/40100), werden Status-Datei `private/secrets/seo-auth.json` → „failed“
    gesetzt und keine weiteren Aufrufe gemacht, bis die Daten neu eingetragen sind.
  - Ein Test unter Verbindungen versucht es bewusst einmal.
- **Eigener Eintrag:**
  - Erkennung nur über `place_id` oder `cid`. Zur Auswahl stehen die Betriebe der letzten Messung, nach Häufigkeit
    sortiert, mit Suchfeld.
  - Nach der Auswahl werden alle automatischen Messungen neu ausgewertet. Möglich ist das, weil je Punkt die ersten
    20 Einträge gespeichert sind (`seo_point_results`).
  - „Die ersten 3 Wettbewerber je Punkt“ sind darin die Zeilen mit Position ≤ 3.
- **Kennzahl:** Anteil der Punkte in den Top 3. Die Veränderung bezieht sich auf die vorige vollständige oder
  teilweise Messung desselben Suchbegriffs im selben Gebiet.

## Aufgaben aus der Messung (01.12.2026)

- **Bereiche:** nur aus dem Raster berechnet: Mitte = bis 1,5 Rasterabstände vom Mittelpunkt, sonst 8 Himmelsrichtungen
  zu je 45°. Keine Stadtteil-Grenzen oder Koordinaten von außen; Wikipedia war aus der Entwicklungsumgebung nicht
  erreichbar, und geschätzte Koordinaten wollte ich nicht eintragen. Die Stadtteile ordnet der Inhaber selbst zu.
- **Schwach:** weniger als 50 % der Messungen (Punkte × Suchbegriffe) in den Top 3. Höchstens 3 Bereiche, schwächster zuerst.
  Eigene Entscheidung, Schwelle im Code (`GSZ_SEO_WEAK_SHARE`).
- **Kunden-Zuordnung:** Textsuche nach dem Stadtteil-Namen im Einsatzort (Schlüsseldienst, letzte 180 Tage, nicht
  abgebrochen) und in der Objektadresse aktiver Verträge. Nur mit gültiger Handynummer, nur wer noch nicht gefragt
  wurde. Kunden, die den Stadtteil nicht in der Adresse haben, werden nicht gefunden (bewusst: lieber zu wenige als falsche).
- **Stadtteil-Seiten:** Liste der vorhandenen Website-Seiten aus Paket G fest hinterlegt (Avenwedde, Spexard, Isselhorst,
  Friedrichsdorf, Kattenstroth, Blankenhagen, Pavenstädt). Kommen Seiten dazu, muss die Liste ergänzt werden.
- **Abstand zum Ersten:** Bewertungszahlen stammen aus der Messung (`rating.votes_count`, Feldname vorläufig, s. oben).
- **Speicherort:** Stadtteile und „erledigt“ in `app_settings` (`geogrid_zones`, `geogrid_done`) – keine Schemaänderung.

## Karte: Leaflet und OpenStreetMap

- **Leaflet 1.9.4:**
  - Lizenz BSD-2-Clause.
  - Lokal ausgeliefert aus `public/assets/leaflet/`: `leaflet.js`, `leaflet.css`, `images/`, `LICENSE.txt`.
  - Herkunft: npm-Paket `leaflet@1.9.4`. Die Tarball-SHA-1 `23fae724e282fa25745aff82ca4d394748db7d8d` stimmt mit der
    Registry überein.
  - Letzte stabile Version vom 18.05.2023. 2.0 liegt nur als Vorabversion vor; Wartungsstand also stabil, aber nicht
    jung.
- **OSM-Kachelbedingungen:**
  - Pflicht: Quellenhinweis („© OpenStreetMap-Mitwirkende“, unten rechts auf der Karte), Referer der Webseite
    (Kacheln mit `referrerPolicy: strict-origin-when-cross-origin`), kein Vorladen und kein Massen-Download.
  - Kacheln werden nur beim Ansehen geladen, das ist geringe Nutzung (ein Nutzer).
  - Eine ausdrückliche Erlaubnis für geringe Nutzung ist nicht belegt. Die Policy verbietet sie aber nicht, wenn die
    Bedingungen eingehalten werden.
  - Bei starker Nutzung müsste ein anderer Kachelanbieter her.
- **Rückfall:** Lädt nach 8 s keine Kachel (offline, blockiert), wird die Karte entfernt und das Farbraster
  angezeigt. Ohne JavaScript ist das Raster ohnehin sichtbar.

## Sonstiges

- **STRATO und ausgehendes HTTPS per cURL:** nicht geprüft. Es gibt dafür eine eigene Zeile im Systemstatus
  („Ausgehende HTTPS-Abfragen“). Sie zeigt „nicht geprüft“, bis unter Verbindungen „Verbindung testen“ einmal
  erfolgreich war.
- **Zugangsdaten:** nur im Tresor (`private/secrets/seo.vault` + `seo.key`, libsodium wie beim Postfach), nie in
  Code, Logs, Tests oder Git. Fehlermeldungen enthalten keine Zugangsdaten. Tests prüfen das für die Anmeldefehler-Meldung.
- **Test-Runner:** `run_php_suites.sh` setzt vor jeder Update-Variante die Anmeldesperre der Testdaten zurück.
  Bei wiederholten Läufen hatte sie „zu viele Versuche“ gemeldet.

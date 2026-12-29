# Offene Punkte (vor Ort / mit echten Daten zu prüfen)

Diese Punkte konnten bei der Entwicklung nicht geprüft werden und werden hier nicht als erledigt ausgegeben.

1. **Update auf STRATO real durchführen** (INSTALLATION-STRATO.md, Teil A) und Systemstatus prüfen.
   Insbesondere: Dürfen die alten Finanzdateien vom PHP-Prozess gelöscht werden? Sonst im Systemstatus gelistete
   Dateien per Dateimanager löschen.
2. **Sicherung in phpMyAdmin importieren** einmal testweise ausprobieren (nicht in die Live-Datenbank, sondern in eine
   zweite, leere STRATO-Datenbank), damit der Rollback-Weg vor Ort bekannt ist. Große Sicherungen können am
   phpMyAdmin-Uploadlimit scheitern; dann SSH-Weg (ROLLBACK.md).
3. **Erster echter Volksbank-Export** (CSV) je Konto hochladen und prüfen, ob Umsätze, Beträge, Daten und Zahler
   stimmen. Die Erkennung ist dem dokumentierten VR-Banking-Format nachgebaut, aber nicht mit einer echten Datei getestet.
   Bei Problemen die Datei **nicht** weitergeben (Bankdaten), sondern nur die Kopfzeile (Spaltennamen) prüfen.
4. **Echtes Postfach**: Am 22.11.2026 auf STRATO eingetragen; „Verbindung testen“ meldete Empfang und
   Versand-Anmeldung in Ordnung; Gesendet-Ordner „Sent Items“ erkannt. Testmail an eine eigene Adresse kam an,
   Gesendet-Kopie bestätigt (Bildschirmfotos des Inhabers). Noch offen: Abruf des Posteingangs (zeigte noch keine Mails).
   Die Schutzschaltung bei falschem Passwort wurde nur simuliert.
5. **Cronjob** bei STRATO einrichten (CRONJOBS.md) und nach einem Tag im Systemstatus den letzten Lauf prüfen.
6. **Geräte**: iPhone (Safari, Home-Bildschirm), iPad hoch/quer, MacBook (Safari/Chrome) einmal durchklicken.
   Die Oberflächen-Tests liefen in Chromium mit den Breiten 390/820/1180/1440 px – kein echter Gerätetest.
7. **Konto = Haus** nach dem Update einmal zuordnen; Zahlernamen für Mieter ergänzen, die nicht selbst überweisen.
8. **Abfallkalender**: Feiertagsverschiebungen werden beim automatischen Abgleich neu zusammengesetzt, wenn der
   Anbieter dieselbe Termin-ID mit neuem Datum liefert. Ob der amtliche Kalender (Abfallnavi) das so tut, ist nicht
   real beobachtet. Sonst erscheint die Änderung wie bisher als „Neue Abfuhrtermine prüfen“.
9. Historische Hinweise in `docs/archiv/` beschreiben ältere Stände und sind keine aktuelle Anleitung.
10. **Google Search Console**: Anbindung nur mit nachgestellten Google-Antworten getestet. Erster echter Abruf mit dem
    Dienstkonto des Inhabers steht aus (Schlüssel hochladen → Website wählen → Daten erscheinen).
11. ~~**Geo-Grid (540) – erste echte Messung**~~ – laut Inhaber am 30.11.2026 durchgelaufen (Ergebnis noch nicht
    gemeinsam angesehen). Ursprünglich: DataForSEO-Zugang unter Verbindungen eintragen, „Verbindung testen“
    (kostenlos), Gebiet einrichten, „Jetzt messen“ (≈ 0,12 $). Feldnamen und Zoom sind nur aus Doku-Auszügen
    übernommen (docs/ANNAHMEN-GEOGRID-540.md) und bis dahin vorläufig.
12. **Geo-Grid – Abgleich von Hand**: 3 Messpunkte in Google Maps am Handy nachsehen (Standort am Punkt, gleicher
    Suchbegriff) und mit der Position in der Zentrale vergleichen.
13. **Geo-Grid – Gerätetest iPhone**: Karte, Antippen eines Punktes, „Das bin ich“ und Rückfall-Raster in Safari.
14. ~~**STRATO – ausgehendes HTTPS per cURL**~~ – funktioniert, da die erste Messung laut Inhaber durchlief. Ursprünglich: nicht geprüft; zeigt sich beim ersten „Verbindung testen“ (Systemstatus).
15. **Sicherheit – Einrichtungssperre auf STRATO prüfen:** Im Dateimanager muss unter `private/` im Einrichtungsordner
    die Datei `complete.json` liegen (siehe docs/SICHERHEITSPRUEFUNG-2026-12.md, Punkt 6). Nicht von hier aus prüfbar.
16. **Sicherheit – Funde 1–5** (mittel/niedrig) aus docs/SICHERHEITSPRUEFUNG-2026-12.md: Entscheidung des Inhabers, ob und wann
    sie behoben werden. Punkt 4 ändert Standardwerte und braucht vorher einen Blick in die Live-Einstellungen.
17. **Design v1 „Heute“ am Gerät ansehen:** iPhone (Safari und Home-Bildschirm), iPad hoch/quer, MacBook. Besonders:
    Fortschrittsbalken, Aufklappen von „Diese Woche“/„Zur Info“, Fahrplan-Linie, Tippen auf „Verschieben“ und den Haken.
18. ~~**Aushang „Mangel melden.“ nach Vorlage des Inhabers** (`docs/vorlagen/aushang-mangel-melden-entwurf.png`, 03.12.2026)~~ **Erledigt 26.12.2026** (PR „Aushang „Mangel melden.“ nach Vorlage“, Prüfen und Drucken siehe Punkt 26).
19. **Helfer-App am Handy eines Mitarbeiters ausprobieren:** iPhone und – falls vorhanden – Android: „Foto vorher“ tippen
    (öffnet die Kamera direkt?), Foto lädt ohne weiteren Tipp, Flugmodus an → Hinweis „Kein Netz“, wieder aus → Knöpfe frei.
20. **Portal am Handy ausprobieren:** QR-Aushang scannen, Meldung im Keller ohne Netz absenden (Hinweis erscheint, Eingaben bleiben),
    mit Netz erneut senden. Hausverwaltung: „Als erledigt markieren“.
21. **Firmenname in der Einstellung „Firma“** steht noch auf „Gebäudeservice Zentrum“ und erscheint so auf Meldeseite, Portal,
    Quittung und Mails. Ändern unter Einstellungen (Live-Datenbank – bewusst nicht vom Code geändert).
22. **Woche/Route am Gerät ansehen** (iPhone, iPad, MacBook). Offen: Die Routen-Vorschau zeigt noch Begriffe aus der Berechnung
    („Offline-Heuristik / Schätzpuffer“) – Umbenennen braucht eine Änderung an der Logik-Datei und kommt in einem eigenen Schritt.

22a. **GSZ-UPDATE-542 hochgeladen (26.12.2026):** läuft laut Inhaber („passt, das funktioniert“). Server-Stand: Programm 542, Datenbank 540. Pull Requests #5–#15 bitte noch der Reihe nach übernehmen, damit GitHub zum Server passt.
23. **Dunkle Zentrale am Gerät ansehen** (iPhone Safari und Home-Bildschirm, iPad, MacBook): Lesbarkeit draußen bei Sonne,
    Statusleiste oben dunkel, Kacheln auf „Heute“ antippen. Seiten außer Heute/Woche sind nur umgefärbt, nicht neu gestaltet:
    bitte melden, wo etwas schwer lesbar ist. Ein an den Home-Bildschirm gehefteter Zentrale-Link zeigt die neue Farbe
    eventuell erst nach neuem Anheften. Entschieden (26.12.2026): kein Umschalter Hell/Dunkel.
24. **Diagramme auf „Heute“ mit echten Zahlen ansehen** (MacBook/iPad quer): Stimmen „Erledigt diese Woche“ und der Monatsumsatz mit deinem Gefühl? Annahme: Aufgaben, die vor dem Einbau von „erledigt am“ abgehakt wurden, zählen am Fälligkeitstag.
25. ~~**Fund aus dem Code-Review (älter, nicht aus dem Design-Umbau):** „Neuer Vertrag“ legt keinen neuen Entwurf an, wenn der Vertrag des Objekts schon gekündigt oder beendet ist. Man landet wieder beim alten Vertrag (`private/contracts.php`, `gszContractCreate`). Vorschlag: eigener kleiner Pull Request, der nur laufende Verträge (Entwurf, versendet, aktiv) wiederverwendet. Ändert Logik, deshalb nicht im Design-PR.~~ **Erledigt 26.12.2026** (PR „Verträge: neuer Vertrag nach Kündigung“).
26. **Aushang „Mangel melden.“ prüfen und drucken (26.12.2026):** Aufbau nach Vorlage (`docs/vorlagen/aushang-mangel-melden-entwurf.png`) umgesetzt, damit ist der frühere Punkt „Aushang nach Vorlage“ erledigt. Annahmen aus der Vorlage, bitte prüfen: „Rund um die Uhr erreichbar“, „Der Inhaber kommt selbst“, „Zahlung erst nach geöffneter Tür“. Probedruck A4 und QR-Scan mit iPhone durch den Inhaber.
27. **Vertrieb → Schlüsseldienst (29.12.2026):** auf STRATO hochladen, Startplan übernehmen, einen Brief zur Probe drucken. Telefonnummern stammen aus öffentlichen Quellen und wurden nicht angerufen.
28. **Zwei ältere Testfehler:** `test_phase3_database` („one matrix request cached“) und `test_service` (Meldegrenze je Haus) schlagen auch ohne die Änderung vom 29.12.2026 fehl. Ursache noch nicht untersucht.
29. **Claude-Verbindung (früher iPhone-Widget) – auf STRATO prüfen** (lokal nur mit nachgestelltem Claude getestet, auch über Apache mit PHP als CGI):
    a) `https://gszintern.de/.well-known/oauth-authorization-server` muss Text mit „issuer“ zeigen, keine Fehlerseite.
    b) Verbindung in Claude herstellen; danach muss unter Einstellungen → Claude-Verbindung „Zuletzt gelesen“ erscheinen.
    c) Blockt STRATO Anfragen von Claude (Adressbereich 160.79.104.0/21), scheitert a) nicht, aber b).
30. **Claude trägt ein (Paket 544) – echter Test steht aus:** Der echte Verbindungsaufbau mit Claude und das Eintragen über die Claude-App wurden **nicht** geprüft, nur mit nachgestelltem Claude. Vor Ort: GSZ-UPDATE-544 hochladen, in Claude neu verbinden (Haken „Aufgaben und Notizen eintragen“ gesetzt lassen), „Trag ein: morgen Test Claude“ sagen, danach unter Einstellungen → Claude-Verbindung den Eintrag sehen und ihn in der Zentrale wieder löschen. Offen ist auch, ob Claude „Montag“ immer richtig in deutscher Zeit auflöst (steht in der Werkzeugbeschreibung, ist aber Sache von Claude).
31. **Zu Punkt 28:** Am 29.12.2026 liefen `test_phase3_database` und `test_service` in einer frischen Testumgebung (MariaDB 10.11) grün, sowohl auf dem Stand 543 als auch mit Paket 544. Die früheren Fehler hängen vermutlich von der Testumgebung ab. Nicht weiter untersucht. `test_setup_browser` (3 Läufe) schlägt hier auf 543 und 544 gleich fehl („actual database authentication rejection classified“): Vermutlich, weil die lokale Test-Datenbank root ohne Passwortprüfung zulässt (Annahme, nicht untersucht).
32. **Bewegungen (Paket 545) – am echten iPhone prüfen:** Ob Abhaken, rollende Zahl, Hinweis, Wackeln und Platzhalter am iPhone flüssig laufen, war hier nicht prüfbar (nur Chromium, ohne echtes Gerät). Vor Ort: auf „Heute“ eine Aufgabe abhaken und rückgängig machen, in der Merkliste „Merken“ leer tippen, einmal mit Bedienungshilfen → Bewegung → „Bewegung reduzieren“ an. Ruckelt etwas, die Stelle melden.
33. **„Gesendet“ im Knopf:** Nach „Senden“ wechselt die Seite, deshalb steht „Gesendet“ nicht im Knopf, sondern im grünen Hinweis des Servers auf der nächsten Seite. Wenn es im Knopf selbst stehen soll, müsste das Senden ohne Seitenwechsel laufen (Änderung an compose.php, nicht Teil von 545).
34. **Claude-Rechte aus Paket 548 – echter Test steht aus:** nur mit synthetischen Daten und nachgestelltem Claude geprüft, nicht mit der echten Claude-App, einem echten Volksbank-Export oder auf STRATO. Offen ist auch, ob große Belege (mehrere Teile) über STRATO zuverlässig durchgehen.

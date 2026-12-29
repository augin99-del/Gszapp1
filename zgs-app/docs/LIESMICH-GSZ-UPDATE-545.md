# GSZ-UPDATE-545 – Bewegungen, die eine Aktion bestätigen

Stand 29.12.2026. Für eine Zentrale mit Programm 542, 543 oder 544. Die Datenbank wird **nicht** geändert (bleibt 540). Dauer etwa 15 Minuten.

**Was neu ist:** Die Zentrale reagiert sichtbar auf das, was du gerade getippt hast. Sonst bewegt sich nichts.
1. **Abhaken** (Aufgaben, Merkliste, Einkaufsliste): Der Kreis füllt sich grün, der Haken zeichnet sich, die Karte wird etwas blasser. Rückgängig läuft umgekehrt.
2. **Kachel „Heute“:** Nach dem Abhaken auf „Heute“ zählt die Kachel sofort mit, die Ziffern rollen kurz um. Vorher erst nach dem Neuladen.
3. **Hinweis unten** („Fröbelstraße 19 erledigt · Rückgängig“): kommt weich herein, geht schneller weg.
4. **Mail „Senden“:** Der Knopf zeigt „Wird gesendet …“. Doppelt tippen schickt die Mail nicht zweimal. „Gesendet“ steht danach im grünen Hinweis, sobald der Mailserver es bestätigt hat.
5. **Fehler im Formular:** Statt der kleinen Sprechblase: roter Rand, ein Satz darunter, was zu tun ist, das Feld wackelt einmal.
6. **Laden:** Bei der Suche und beim Mail-Abrufen erscheinen graue Zeilen, wenn es länger als einen Moment dauert.

Ist am iPhone „Bewegung reduzieren“ eingeschaltet (Einstellungen → Bedienungshilfen → Bewegung), wechselt alles sofort, ohne Bewegung.

Im Paket ist alles seit Paket 542, also auch 543 (Schlüsseldienst) und 544 (Claude trägt ein). Es passt deshalb, egal welcher dieser Stände gerade auf dem Server liegt.

## 1. Sicherung
1. Zentrale öffnen → **Sicherung und Update** → Sicherung erstellen und auf den Mac laden.
2. Im STRATO-Dateimanager diese Datei auf den Mac laden (für den Weg zurück): `zgs-app/public/.htaccess`.

## 2. Hochladen
1. ZIP auf dem Mac entpacken. Darin liegen `zgs-app/public/` und `zgs-app/private/`.
2. Die beiden Ordner auf dem Server **zusammenführen/ersetzen**. Den Ordner auf dem Server vorher **nie** löschen.
3. Die Datei `public/.htaccess` muss mit hoch. Der Mac blendet sie aus: im Finder `Cmd + Shift + .` drücken.
4. Auf dem Server bleiben unberührt, sie sind nicht im ZIP: `private/config.php`, `private/server-config/`, `private/secrets/`, `private/uploads/`, `private/backups/`.

## 3. Prüfen
1. Zentrale am iPhone öffnen und anmelden. Einmal nach unten ziehen zum Neuladen (damit das iPhone die neue Gestaltung holt).
2. Einstellungen → **Systemstatus**: Die Programmdateien müssen vollständig sein.
3. Auf „Heute“ eine Aufgabe abhaken: Haken zeichnet sich, die Kachel oben zählt mit. Unten „Rückgängig“ tippen.
4. Merkliste → „Merken“ ohne Text tippen: Feld wird rot, darunter „Bitte kurz aufschreiben, was zu tun ist.“
5. Ruckelt etwas am iPhone, bitte melden. Das konnte vorab nicht am echten Gerät geprüft werden.

Wenn 544 vorher noch nicht oben war: die Schritte 3 und 4 aus der Anleitung zu Paket 544 (Claude-Verbindung) gelten genauso.

## Zurück auf vorher
- **Nur die Bewegungen weg:** das Paket von vorher (GSZ-UPDATE-544) noch einmal genauso hochladen. Die Datenbank bleibt, wie sie ist.
- **Fehlerseite „Internal Server Error“ nach dem Hochladen:** die gesicherte `public/.htaccess` zurückkopieren.
- Die Datenbank-Sicherung aus Schritt 1 brauchst du nur, falls etwas ganz anderes schiefgeht.

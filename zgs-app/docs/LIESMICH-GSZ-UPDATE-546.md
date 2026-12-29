# GSZ-UPDATE-546 – Jede Sache einzeln abhaken

Stand 29.12.2026. Für eine Zentrale mit Programm 542, 543, 544 oder 545. Die Datenbank wird **nicht** geändert (bleibt 540). Dauer etwa 15 Minuten.

**Was neu ist:** Auf „Heute“ und im Tagesplan hakst du jede Sache einzeln ab. Ein To-do am selben Objekt ist eine eigene Karte unter dem Einsatz und bleibt offen, wenn du nur den Einsatz (z. B. Mülltonnen) abhakst.

Im Paket ist alles seit Paket 542, also auch 543 (Schlüsseldienst), 544 (Claude trägt ein) und 545 (Bewegungen). Es passt deshalb, egal welcher dieser Stände gerade auf dem Server liegt.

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
3. Auf „Heute“ einen Einsatz abhaken, an dessen Objekt noch ein To-do offen ist: Nur der Einsatz wird grün. Seite neu laden: Das To-do steht weiter offen da.
4. Nicht am echten iPhone geprüft, nur in Chromium mit Testdaten. Auffälliges bitte melden.

Wenn 544 vorher noch nicht oben war: die Schritte 3 und 4 aus der Anleitung zu Paket 544 (Claude-Verbindung) gelten genauso.

## Zurück auf vorher
- **Diese Änderung wieder weg:** das Paket von vorher (GSZ-UPDATE-545) noch einmal genauso hochladen. Die Datenbank bleibt, wie sie ist.
- **Fehlerseite „Internal Server Error“ nach dem Hochladen:** die gesicherte `public/.htaccess` zurückkopieren.
- Die Datenbank-Sicherung aus Schritt 1 brauchst du nur, falls etwas ganz anderes schiefgeht.

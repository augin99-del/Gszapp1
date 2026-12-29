# GSZ-UPDATE-547 – Kontoauszüge über Claude einreichen

Stand 29.12.2026. Voraussetzung: Auf dem Server läuft GSZ-UPDATE-546. Die Datenbank wird **nicht** geändert (bleibt 540).

**Was neu ist:** Du schickst Claude im Chat den CSV-Export (oder CAMT-XML) eines Volksbank-Vermieterkontos, Claude reicht ihn in der Zentrale ein. Doppelte Umsätze werden erkannt. Zuordnen von Mieten und Kosten machst du weiter in der Zentrale.

## 1. Sicherung
Zentrale → **Sicherung und Update** → Sicherung erstellen und herunterladen.

## 2. Hochladen
1. ZIP entpacken. Darin liegen 6 Dateien in `zgs-app/private/` und `zgs-app/public/`.
2. Auf STRATO in die gleichen Ordner unter `zgs-app-380/zgs-app/` laden und vorhandene Dateien ersetzen. Nichts löschen.
3. Einstellungen → **Systemstatus**: Die Programmdateien müssen vollständig sein.

## 3. Claude neu verbinden
Die bestehende Verbindung bekommt das neue Recht nicht von selbst.
1. Einstellungen → **Claude-Verbindung** → Zentrale-Passwort → „Verbinden freigeben“ (15 Minuten).
2. In Claude den Connector GSZ-Zentrale trennen und neu verbinden.
3. Auf der Seite der Zentrale den Haken **„Kontoauszüge einreichen“** setzen (ist anfangs leer), dann „Verbinden“.

## 4. Erster Kontoauszug je Haus
Das Konto muss einem Haus zugeordnet sein (Immobilien → Mieten & Kontoauszug). Der erste Auszug eines Kontos landet nur als Vorschau: Link öffnen, prüfen, „Übernehmen“ (innerhalb von 2 Stunden). Damit ist die IBAN bestätigt, danach übernimmt Claude direkt. Fehlt in der Datei die Konto-IBAN, bleibt es immer bei der Vorschau.

PDF und Fotos kann die Zentrale nicht einlesen.

## Zurück auf vorher
Die 5 ersetzten Dateien aus GSZ-UPDATE-546 wieder hochladen. Ausschalten ohne Hochladen: Einstellungen → Claude-Verbindung → „Eintragen ausschalten“ oder „Verbindung trennen“.

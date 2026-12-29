# GSZ-UPDATE-548 – Mehr mit Claude: Kalender, Kontoauszüge, Nebenkosten, Baustelle, Vertrieb

Stand 29.12.2026. Voraussetzung: Auf dem Server läuft GSZ-UPDATE-546. Paket 547 wird **nicht** gebraucht, es ist hier enthalten. Die Datenbank wird **nicht** geändert (bleibt 540). Dauer etwa 15 Minuten.

## 1. Sicherung
Zentrale → **Sicherung und Update** → Sicherung erstellen und herunterladen.

## 2. Hochladen
1. ZIP entpacken. Darin liegen Dateien in `zgs-app/private/` und `zgs-app/public/`.
2. Auf STRATO in die gleichen Ordner unter `zgs-app-380/zgs-app/` laden und vorhandene Dateien ersetzen. Nichts löschen.
3. Einstellungen → **Systemstatus**: Die Programmdateien müssen vollständig sein.

## 3. Claude neu verbinden
Die bestehende Verbindung bekommt die neuen Rechte nicht von selbst.
1. Einstellungen → **Claude-Verbindung** → Zentrale-Passwort → „Verbinden freigeben“ (15 Minuten).
2. In Claude den Connector GSZ-Zentrale trennen und neu verbinden.
3. Auf der Seite der Zentrale die gewünschten Haken setzen. Die neuen sind anfangs alle leer.

| Haken | Claude darf | Claude darf nicht |
|---|---|---|
| Kalender | jeden Tag lesen; Aufgaben verschieben, abhaken, wieder öffnen, Notiz ergänzen | löschen, Titel oder Termine ändern |
| Kontoauszüge | CSV- oder CAMT-Export der Vermieterkonten einreichen | Umsätze zuordnen, ändern, löschen |
| Nebenkosten | Grundlagen lesen, Belege ablegen (PDF/JPG/PNG bis 3 MB), Kosten als Entwurf, Vorschau berechnen | Kosten freigeben, Abrechnung abschließen oder versenden |
| Baustelle | Gewerke, Termine, To-dos, Mängel lesen und eintragen | Kosten und Rechnungen sehen |
| Vertrieb | Kontakte lesen und anlegen, Gespräche mit Wiedervorlage festhalten | Mails senden, Stammdaten ändern |

## 4. Kurz testen
1. „Was steht im Januar in meiner Zentrale?“
2. „Trag ein: übermorgen Test“ und danach „Schieb den Test um einen Tag“.
3. Einstellungen → Claude-Verbindung: Unter „Zuletzt von Claude geändert“ steht die Änderung.

## Gut zu wissen
- **Erster Kontoauszug je Haus:** landet nur als Vorschau, innerhalb von 2 Stunden bestätigen. Danach geht es direkt.
- **Heizkosten:** Claude legt sie nur als Entwurf ohne Umlage an. Messdienst- und CO₂-Angaben ergänzt du in der Zentrale.
- **Datenschutz:** Was Claude liest oder was du schickst, läuft durch den Chat, bei Nebenkosten also auch Mieternamen und Beträge.
- **Grenze:** höchstens 100 Änderungen am Tag, dazu wie bisher 50 neue Aufgaben und Notizen.

## Zurück auf vorher
Die ersetzten Dateien aus GSZ-UPDATE-546 wieder hochladen. Sofort ausschalten geht ohne Hochladen: Einstellungen → Claude-Verbindung → „Eintragen ausschalten“ (Lesen bleibt) oder „Verbindung trennen“ (alles aus).

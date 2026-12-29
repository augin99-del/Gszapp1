# GSZ-UPDATE-544 – Claude trägt Aufgaben ein

Stand 29.12.2026. Für eine Zentrale mit Programm 542 oder 543. Die Datenbank wird **nicht** geändert (bleibt 540). Dauer etwa 20 Minuten.

**Was neu ist:** Du sagst Claude unterwegs „Trag ein: Montag Amtsgericht anrufen.“ Am Montag steht die Aufgabe unter „Heute“. Ohne Tag („Notiz: Silikon kaufen“) landet der Text auf der Merkliste. Claude kann nur neu anlegen. Ändern, verschieben, abhaken oder löschen kann Claude nicht, und Mails schickt Claude auch keine.

Im Paket ist alles seit Paket 542, also auch der Reiter „Schlüsseldienst“ aus Paket 543. Es passt deshalb, egal ob 543 schon hochgeladen ist.

## 1. Sicherung
1. Zentrale öffnen → **Sicherung und Update** → Sicherung erstellen und auf den Mac laden.
2. Im STRATO-Dateimanager diese Datei auf den Mac laden (für den Weg zurück): `zgs-app/public/.htaccess`.

## 2. Hochladen
1. ZIP auf dem Mac entpacken. Darin liegen `zgs-app/public/` und `zgs-app/private/`.
2. Die beiden Ordner auf dem Server **zusammenführen/ersetzen**. Den Ordner auf dem Server vorher **nie** löschen.
3. Die Datei `public/.htaccess` muss mit hoch. Der Mac blendet sie aus: im Finder `Cmd + Shift + .` drücken.
4. Auf dem Server bleiben unberührt, sie sind nicht im ZIP: `private/config.php`, `private/server-config/`, `private/secrets/`, `private/uploads/`, `private/backups/`.

## 3. Prüfen
1. Zentrale öffnen und anmelden.
2. Einstellungen → **Systemstatus**: Die Programmdateien müssen vollständig sein.
3. Einstellungen: Der Eintrag heißt jetzt **Claude-Verbindung** (vorher „iPhone-Widget“).
4. `https://gszintern.de/.well-known/oauth-authorization-server` öffnen. Richtig ist Text, in dem `zentrale:aufgaben` steht. Bei „404“ fehlt die neue `.htaccess`.

## 4. Claude verbinden (auch wenn Claude schon verbunden war)
Eine alte Verbindung darf weiter nur lesen. Fürs Eintragen einmal neu verbinden:
1. Einstellungen → **Claude-Verbindung** → „Neu verbinden“ bzw. „Verbinden freigeben“ → Zentrale-Passwort → gilt 15 Minuten.
2. In Claude: Einstellungen → Connectors → beim Connector **GSZ-Zentrale** neu verbinden. Gibt es ihn noch nicht: eigenen Connector hinzufügen, Name `GSZ-Zentrale`, Adresse `https://gszintern.de/mcp.php`.
3. Es öffnet sich die Seite der Zentrale. Dort steht, was Claude darf. Den Haken **„Aufgaben und Notizen eintragen“** gesetzt lassen, anmelden, „Verbinden“ tippen. Das Passwort nie in einen Chat schreiben.
4. **Damit Claude nicht jedes Mal nachfragt:** In Claude unter Einstellungen → Connectors → GSZ-Zentrale bei den Werkzeugen `aufgabe_anlegen` und `notiz_anlegen` die Erlaubnis auf **„Immer erlauben“** stellen.
5. Ausprobieren: Claude sagen „Trag ein: morgen Test Claude“. Claude antwortet mit einem Satz und einem Link. Unter Einstellungen → Claude-Verbindung steht der Eintrag in der Liste. Danach die Test-Aufgabe in der Zentrale löschen.

## Gut zu wissen
- **Ausschalten:** Einstellungen → Claude-Verbindung → „Eintragen ausschalten“. Wirkt sofort, Claude kann dann nur noch lesen.
- **Grenzen:** höchstens 50 Einträge am Tag. Doppelt Gesagtes innerhalb von 10 Minuten wird nur einmal eingetragen. Datum von heute bis 12 Monate voraus. Ist ein Objektname unklar („Fröbelstraße“ bei zwei Häusern), trägt Claude nichts ein und fragt nach.
- In jeder Aufgabe steht unter „Änderungshistorie“: „von Claude eingetragen“.

## Zurück auf vorher
- **Nur Eintragen stoppen:** „Eintragen ausschalten“ (siehe oben) oder „Verbindung trennen“.
- **Fehlerseite „Internal Server Error“ nach dem Hochladen:** die gesicherte `public/.htaccess` zurückkopieren. Die Zentrale läuft dann wieder, nur die Claude-Verbindung nicht.
- **Ganz zurück auf 542/543:** das Paket von vorher (GSZ-UPDATE-542 bzw. 543) noch einmal genauso hochladen, die gesicherte `public/.htaccess` zurückkopieren und im Dateimanager diese neuen Dateien löschen: `public/widget.php`, `public/mcp.php`, `public/mcp_authorize.php`, `public/mcp_token.php`, `public/mcp_register.php`, `public/mcp_meta.php`, `private/widget_api.php`, `private/widget_write.php`, `private/secrets/claude-zugang.json`, `private/secrets/claude-zugang.lock`. Die Datenbank bleibt, wie sie ist. Aufgaben, die Claude angelegt hat, bleiben als normale Aufgaben stehen.
- Die Datenbank-Sicherung aus Schritt 1 brauchst du nur, falls etwas ganz anderes schiefgeht.

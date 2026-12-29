# Claude-Verbindung (früher „iPhone-Widget“, 19.12.2026, Schema bleibt 540)

Aktuelle Anleitung mit Eintragen: LIESMICH im Paket GSZ-UPDATE-544. Dieser Text beschreibt den ersten Stand (nur lesen).

Für eine laufende Zentrale mit Stand 540. Die Datenbank wird nicht geändert. Dauer etwa 15 Minuten.

## 1. Vorher
1. In der Zentrale unter **Sicherung und Update** eine Sicherung erstellen und herunterladen.
2. Auf dem Server den Ordner `zgs-app/public/` und `zgs-app/private/` als Kopie behalten oder mindestens diese vier Dateien auf den Mac laden:
   `public/.htaccess`, `public/bootstrap.php`, `public/settings.php`, `private/release_integrity.json`.

## 2. Hochladen
1. ZIP auf dem Mac entpacken.
2. Den Inhalt von `zgs-app/public/` und `zgs-app/private/` über die bestehenden Ordner kopieren: **zusammenführen/ersetzen, niemals den Ordner auf dem Server vorher löschen.**
3. `public/.htaccess` muss dabei sein. Der Mac blendet sie aus: im Finder `Cmd + Shift + .` drücken.
4. Auf dem Server bleiben unberührt (nicht im ZIP): `private/config.php`, `private/server-config/`, `private/secrets/`, `private/uploads/`, `private/backups/`.

## 3. Prüfen
1. Zentrale öffnen und anmelden. Öffnet sich „Sicherung und Update“, war der Stand älter als 540: den Anweisungen dort folgen.
2. Einstellungen → Systemstatus: Die Programmdateien müssen vollständig sein.
3. `https://gszintern.de/.well-known/oauth-authorization-server` öffnen. Richtig ist eine Textzeile, in der `issuer` steht. Bei „404“ fehlt die neue `.htaccess`.

## 4. Claude verbinden
1. Einstellungen → **Claude-Verbindung** → Zentrale-Passwort eingeben → „Verbinden freigeben“ (gilt 15 Minuten).
2. In Claude einen eigenen Connector hinzufügen: Name `GSZ-Zentrale`, Adresse `https://gszintern.de/mcp.php`.
3. Auf der Seite der Zentrale anmelden und „Verbinden“ tippen. Das Passwort nie in einen Chat schreiben.
4. Nach dem ersten Abruf steht unter Einstellungen → Claude-Verbindung „Zuletzt gelesen“.

## Zurück auf vorher
- Zeigt die Zentrale nach dem Hochladen „Internal Server Error“: die alte `public/.htaccess` zurückkopieren. Die Zentrale läuft dann wieder, nur die Claude-Verbindung nicht.
- Ganz zurück: die vier gesicherten Dateien zurückkopieren und löschen: `public/widget.php`, `public/mcp.php`, `public/mcp_authorize.php`, `public/mcp_token.php`, `public/mcp_register.php`, `public/mcp_meta.php`, `private/widget_api.php`, `private/secrets/claude-zugang.json`, `private/secrets/claude-zugang.lock`.
- Nur die Verbindung beenden: Einstellungen → Claude-Verbindung → „Verbindung trennen“.

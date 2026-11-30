# Installation auf STRATO – Version 390

## 0. Update 380 → 390 (Geo-Grid) – der normale Weg ab Stand 380

Dauer etwa 10 Minuten. **Vorher prüfen:** Mehr → Einstellungen → Systemstatus zeigt Schema **380**. Steht dort ein
höherer Stand (Pakete GSZ-UPDATE-4xx/5xx aus dem anderen Arbeitszweig), dieses Paket **nicht** einspielen
(siehe docs/ANNAHMEN-390.md, Nummernkonflikt).

1. **ZIP prüfen.** `GSZ-ZENTRALE-KOMPLETT-STRATO-390.zip` und `SHA256SUMS-390.txt` herunterladen,
   Prüfsumme vergleichen (Mac: `shasum -a 256 GSZ-ZENTRALE-KOMPLETT-STRATO-390.zip`).
2. **Dateien hochladen.** ZIP entpacken, Inhalt von `zgs-app/public/` und `zgs-app/private/` per SFTP über die
   bestehenden Ordner kopieren („ersetzen“). `private/config.php`, `server-config/`, `secrets/`, `uploads/` und
   `backups/` sind nicht im ZIP und bleiben unberührt.
3. **Sicherung.** Anmelden → „Sicherung und Update“ öffnet sich → „Sicherung jetzt erstellen“ → herunterladen und
   auf dem Mac aufbewahren.
4. **Update.** Häkchen „Sicherung heruntergeladen“, Zentrale-Passwort, „Update jetzt ausführen“. Migration 390 legt
   nur 5 neue Tabellen und neue Spalten an; alle Daten (auch bisherige SEO-Messungen) bleiben unverändert.
5. **Prüfung.** Systemstatus: „Alles Wesentliche in Ordnung“, Schema 390. Die neue Zeile „Ausgehende HTTPS-Abfragen“
   steht bis zum ersten Verbindungstest auf „nicht geprüft“ – das ist richtig.
6. **Einrichten** (TAEGLICHE-NUTZUNG.md, Abschnitt „Sichtbarkeit bei Google Maps“): DataForSEO-Zugang unter
   Verbindungen eintragen → „Verbindung testen“ → SEO-Seite → Gebiet einrichten → „Jetzt messen“ → „Das bin ich“.

Zurück auf 380: Sicherung aus Schritt 3 einspielen (ROLLBACK.md) und die 380-Dateien wieder hochladen.


## A. Update einer bestehenden 370-Installation (führt direkt auf 390)

Dauer etwa 15 Minuten. Es gibt nur eine Live-Datenbank – deshalb ist Schritt 3 Pflicht.

1. **ZIP prüfen.** `GSZ-ZENTRALE-KOMPLETT-STRATO-390.zip` herunterladen. Optional die Prüfsumme mit
   `SHA256SUMS-390.txt` vergleichen.
2. **Dateien hochladen.** ZIP auf dem Mac entpacken. Den Inhalt von `zgs-app/public/` und `zgs-app/private/` per
   SFTP/STRATO-Dateimanager über die bestehenden Ordner kopieren („ersetzen“).
   Nicht löschen oder überschreiben: `private/config.php`, `private/server-config/`, `private/secrets/`,
   `private/uploads/`, `private/backups/` (sind im ZIP nicht enthalten, bleiben also unberührt).
3. **Anmelden → Sicherung.** In der Zentrale anmelden. Weil die Datenbank noch auf 370 steht, öffnet sich
   automatisch „Sicherung und Update“.
   - „Sicherung jetzt erstellen“ tippen.
   - Die Sicherung herunterladen („Sicherung vom … herunterladen“) und auf dem Mac aufbewahren.
4. **Update ausführen.** Häkchen „Sicherung heruntergeladen“ setzen, eigenes Zentrale-Passwort eingeben,
   „Update jetzt ausführen“. Die Zentrale
   - prüft, ob alle Programmdateien vollständig hochgeladen sind (Dateimanifest),
   - führt Migration 380 und 390 aus (380 entfernt nur die 24 Finanztabellen, ergänzt Mietabgleich, fasst Abfall-Aufgaben zu Blöcken zusammen),
   - löscht die nicht mehr benötigten Programmdateien des Finanzbereichs,
   - entfernt alte Finanz-/Bank-Einstellungen aus der verschlüsselten Konfiguration,
   - übernimmt ein bisher gespeichertes Mail-Passwort in den neuen Passwort-Speicher.
5. **Kontrolle.** Mehr → Einstellungen → Systemstatus: es soll „Alles Wesentliche in Ordnung“ stehen.
   Wenn „Alte Programmdateien entfernt“ einen Hinweis zeigt, die genannten Dateien per Dateimanager löschen.
6. **Einmalig einrichten.**
   - Immobilien: jedes Volksbank-Konto seinem Haus zuordnen (die Zentrale weist auf der Startseite darauf hin).
   - E-Mail: Mehr → Einstellungen → E-Mail einrichten → Postfach-Passwort einmal eintragen → „Verbindung testen“.

Mit SSH (falls im Tarif vorhanden) geht Schritt 3–4 auch so (legt die Sicherung automatisch an):
`php zgs-app/private/install.php --upgrade --backup-confirmed`

Ältere Stände als 370 werden über den Browser nur mit vorübergehend gesetztem `allow_web_update => true`
aktualisiert (siehe docs/archiv) oder über den grafischen Einrichtungsassistenten `setup.php`.

## B. Neuinstallation (leere Datenbank)

1. Bei STRATO eine leere MariaDB-Datenbank (utf8mb4) anlegen, Domain-Webroot auf `zgs-app/public/` setzen, SSL aktivieren.
2. ZIP hochladen und entpacken.
3. `https://<domain>/setup.php` öffnen und dem Assistenten folgen (Einmalcode aus `private/runtime-setup/access-code.txt`
   im Dateimanager, Datenbankzugang, Schema anlegen, Inhaber anlegen, abschließen).

## Voraussetzungen

PHP 8.2+ (64 Bit) mit pdo_mysql, mbstring, iconv, fileinfo, zlib, openssl, sodium, session, json; DOM optional (nur für
CAMT-Kontoauszüge). MariaDB 10.6+. HTTPS. Kein Node/Python auf dem Server nötig.

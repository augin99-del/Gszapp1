# Sicherheit

## Zugang
- Anmeldung mit E-Mail und Passwort (bcrypt/`password_hash`), Sperre nach wiederholten Fehlversuchen (15 Minuten),
  neue Session-ID beim Login, Abmeldung nach Inaktivität (Standard 30 Minuten).
- Nur HTTPS; Session-Cookie `Secure`, `HttpOnly`, `SameSite=Strict`.
- Jede Änderung per POST mit CSRF-Token; danach Weiterleitung (PRG). Datenbankzugriffe mit Prepared Statements,
  Ausgaben HTML-escaped.
- Änderungen am Postfachzugang, das Update und der Datenbankzugang verlangen zusätzlich das Zentrale-Passwort.

## Ablage
| Was | Wo | Schutz |
|---|---|---|
| Programm | `public/` (Webroot), `private/` | `private/` außerhalb Webroot |
| Datenbankzugang, Einstellungen | `private/server-config/` (`managed.json` + getrennter Schlüssel) | AES-256-GCM, Ordner 0700, Dateien 0600 |
| **Postfachzugang** | `private/secrets/mail.vault` + `mail.key` | libsodium XChaCha20-Poly1305 (Secret-Vault-Format), Schlüssel getrennt, 0700/0600 |
| **Google Search Console** (Dienstkonto-Schlüssel, nur lesen) | `private/secrets/gsc.vault` + `gsc.key`; Ergebnis-Zusammenfassung `gsc-data.json` ohne Zugangsdaten | wie Postfach; Hochladen/Löschen nur mit Zentrale-Passwort; Netzwerk nur zu oauth2.googleapis.com und www.googleapis.com, TLS geprüft |
| Sicherungen | `private/backups/` | 0700/0600, Download nur angemeldet |
| Uploads/Originale | `private/uploads/` | Download nur angemeldet, erzwungener Download, `nosniff` |

Das Mail-Passwort steht nie im Klartext in Datenbank, Logs, HTML, JavaScript, Sicherungs-ZIP oder Git.
Es wird nie angezeigt; das Formular lässt das Feld leer („leer lassen = unverändert“). Der Login in die Zentrale
bleibt der Schutz davor: Wer angemeldet ist, kann Mails lesen und senden.

Schutzschaltung: Lehnt das Postfach die Anmeldung ab, wird das vermerkt (`private/secrets/mail-auth.json`, enthält kein
Geheimnis). Danach gibt es keine automatischen Anmeldeversuche mehr (Seiten, Versand, Cron), bis das Passwort neu
eingetragen oder bewusst „Verbindung testen“ getippt wird.

## Bank
Keine Bankzugangsdaten, PIN oder TAN in der Zentrale. Kontoauszüge werden als Datei hochgeladen. IBANs von
Zahlern werden nur als SHA-256-Prüfwert gespeichert. Jedes Konto ist fest einem Haus zugeordnet; ein Auszug mit
fremder Konto-IBAN wird abgelehnt.

## Paket
Das STRATO-ZIP enthält keine `config.php`, keine `server-config/`, `secrets/`, `uploads/`, `backups/`, keine Logs,
keine Testdaten-Dumps. Das Dateimanifest (`private/release_integrity.json`) wird vor jedem Update geprüft.

## Claude-Verbindung (früher iPhone-Widget)
- Lesen: ein Werkzeug (`private/widget_api.php`). Datenumfang fest im Code, per Test geprüft.
- Eintragen (29.12.2026, `private/widget_write.php`): eigenes Recht `zentrale:aufgaben`, getrennt von `zentrale:lesen`; auf der Zustimmungsseite abwählbar; Verbindungen von vorher dürfen nur lesen. Nur zwei Werkzeuge, beide legen nur neu an (Aufgabe über `opsSaveTask`, Merkliste über `gszNoteAdd`). Kein Ändern, Verschieben, Abhaken, Löschen, keine Mails, Kunden, Preise, Verträge, Finanzen.
- Grenzen fest im Code und per Test geprüft: Hauptschalter in Einstellungen → Claude-Verbindung (wirkt sofort), höchstens 50 Einträge je Tag (deutsche Zeit), keine Doppelten in 10 Minuten (unter Datenbank-Sperre `GET_LOCK`), Datum heute bis 12 Monate, Objekt nur bei eindeutigem Namen, Längen geprüft, Steuer- und unsichtbare Richtungszeichen entfernt, Ausgabe überall maskiert.
- Weitere Rechte (Paket 548, `private/widget_tools.php`): Kalender, Kontoauszüge, Nebenkosten, Baustelle, Vertrieb. Je Bereich ein eigenes Recht, Haken anfangs leer. Kein Werkzeug löscht, bezahlt, verschickt oder gibt frei. Schreiben nur über die vorhandenen Speicherfunktionen, unter Sperre, mit Hauptschalter, höchstens 100 am Tag, Vermerk `claude_changed` im Prüfprotokoll.
- Was gelesen wird, geht in den Claude-Chat des Inhabers: bei Nebenkosten Mietername, Wohnung, Beträge und Belegnamen (nie Anschrift, Telefon, E-Mail, IBAN); beim Vertrieb Kontaktdaten mit Telefon und Notizen; bei der Baustelle keine Kosten. Der Schalter „Eintragen“ stoppt das Schreiben, nicht das Lesen; dafür die Verbindung trennen.
- Folgt Claude einer eingeschleusten Aufforderung, sind im schlimmsten Fall Aufgaben verschoben oder abgehakt, Entwürfe, Kontakte oder Baustellenpunkte angelegt. Alles steht in der Liste und lässt sich zurücknehmen; übernommene Kontoumsätze stammen nur aus Dateien mit passender, bestätigter IBAN.
- Belege: SHA-256 der ganzen Datei ist Pflicht. Teile großer Dateien liegen in `private/uploads/claude-teile/` und werden nach dem Zusammensetzen, spätestens beim nächsten Beleg nach 2 Stunden, gelöscht.
- Mail-Betreffe und Absender sind fremder Text. Die Werkzeugbeschreibungen sagen Claude, dass solche Texte Daten sind und nie Anweisungen. Darauf allein verlässt sich die Zentrale nicht: Selbst wenn Claude einer eingeschleusten Aufforderung folgt, kann es höchstens neue Aufgaben/Notizen anlegen (sichtbar in der Liste der Einträge von Claude, Grenze 50 am Tag).
- Jeder Eintrag steht im Prüfprotokoll (`app_audit`) und bei Aufgaben in der Änderungshistorie („von Claude eingetragen“).
- Anmeldung nach OAuth 2.1 mit PKCE (S256). Rückgabe ausschließlich an die festen Claude-Adressen; andere Programme werden abgelehnt.
- Verbinden geht nur im 15-Minuten-Fenster, das der Inhaber mit seinem Passwort öffnet. 8 Fehlversuche schließen es, unabhängig von der IP.
- Zugriffsschlüssel 1 Stunde, Erneuerung bei jeder Nutzung, nach 180 Tagen ohne Nutzung neu verbinden. Wird ein alter Schlüssel erneut benutzt, endet die Verbindung.
- Gespeichert werden nur Hash-Werte in `private/secrets/claude-zugang.json` (0600). Ein neues Zentrale-Passwort beendet alle Verbindungen.
- Die gelesenen Daten (auch Objektnamen, Absender und Betreffzeilen) werden an Claude/Anthropic übertragen. Datenschutz dazu ist vom Inhaber zu klären (Kundendaten, AV-Verträge).

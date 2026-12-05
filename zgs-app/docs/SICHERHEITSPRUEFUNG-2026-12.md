# Sicherheitsprüfung – 01.12.2026 (Stand Schema 540)

**Art der Prüfung:** Durchsicht des Quellcodes (statisch) aller Zugänge von außen und Suche nach Zugangsdaten im
Repository inklusive Git-Historie. **Kein** Angriffstest gegen gszintern.de, **kein** Test auf STRATO. Die bestehenden
automatischen Tests (PHP 75/75 am 01.12.2026) prüfen Teile davon mit (Token, Sperren, Uploads), wurden für diesen
Bericht aber nicht erweitert.

## Ergebnis

**Kein kritischer und kein hoher Fund.** Deshalb kein Sicherheits-Pull-Request.

| # | Schweregrad | Fund | Ort | Empfehlung |
|---|---|---|---|---|
| 1 | Mittel | Anmeldebremse zählt je *E-Mail + IP*. Wer viele IP-Adressen nutzt, kann es länger probieren. Abgemildert durch bcrypt und nur einen Inhaber-Zugang. | `private/platform.php` `gszLoginAttempt` | Zusätzlich eine Bremse je E-Mail (unabhängig von der IP), z. B. 20 Versuche/Stunde. |
| 2 | Niedrig | Wecker-Schlüssel steht in der Adresse (`tick.php?k=…`) und damit in Server-Logs und bei cron-job.org. Missbrauch löst nur die Hintergrundaufgaben früher aus, liest nichts aus. | `public/tick.php` | Hinnehmbar. Bei Verdacht unter Benachrichtigungen neu erzeugen. |
| 3 | Niedrig | Portal-Knöpfe (abhaken/wieder öffnen) ohne CSRF-Token. Schutz: geheimer Link + Herkunftsprüfung; ein *fehlender* Origin-Header wird aber akzeptiert. | `public/portal.php` | Herkunft auch bei fehlendem Origin über Referer prüfen oder ein Formular-Token aus dem Link ableiten. |
| 4 | Niedrig | Echte Inhaberdaten als Standardwerte im Code (Name, Google-Bewertungs- und Profil-Link). Öffentlich bekannte Firmendaten, widerspricht aber der eigenen Regel „keine echten Personendaten im Code“. | `private/leads.php` `GSZ_SETTING_DEFAULTS` | Standardwerte leeren; Werte stehen nach der Einrichtung ohnehin in `app_settings`. **Vorher prüfen, dass sie in der Live-Datenbank gespeichert sind** (sonst fehlen sie nach dem Update). |
| 5 | Niedrig | Seiten der Zentrale (angemeldet) senden keine Content-Security-Policy; öffentliche Seiten und Datei-Downloads schon. | `private/http_security.php` | Später eine CSP ergänzen, wenn keine Inline-Skripte mehr nötig sind (Design-Phase). |
| 6 | Info | `setup.php` ist ohne Anmeldung erreichbar. Geschützt durch 64-stelligen Einrichtungscode aus einer privaten Datei und Bremse (12 Versuche/15 Min). Nach Abschluss gesperrt, wenn `private/…/complete.json` existiert. | `public/setup.php`, `private/setup_core.php` | **Nicht geprüft:** ob die Sperrdatei auf STRATO existiert (offener Punkt). |
| 7 | Info | Melde-Seite und Portal zeigen die Objektadresse. | `public/melden.php`, `public/portal.php` | In Phase 3 auf den Objektnamen reduzieren (Vorgabe Inhaber). |

## Geprüft und unauffällig

- **Öffentliche Seiten ohne Anmeldung** (10): `melden.php`, `portal.php`, `portal_photo.php`, `quittung.php`, `helfer.php`
  (eigener Login), `setup.php`, `tick.php`, `web_calc.php`, `web_status.php`, `web_track.php`. Alle übrigen 86 Seiten
  prüfen die Inhaber-Anmeldung, bevor sie Eingaben oder die Datenbank anfassen.
- **Geheime Links** (QR-Meldung, Portal): 192 Bit Zufall, Format geprüft, zeitkonstanter Vergleich, abschaltbar und erneuerbar.
  Quittung: 128 Bit, 90 Tage gültig.
- **Mieter-Meldung:** Pflichtfelder geprüft, Honeypot, Mengenbremse je Haus (6/Stunde, 20/Tag), Foto wird neu kodiert
  (Metadaten/Standort entfernt), Speicherung außerhalb des Webroots.
- **Helfer-App:** eigene Zugänge mit Sperre nach Fehlversuchen, sieht und ändert nur eigene, zugeteilte Aufgaben
  (jede Aktion prüft `assigned_worker_id` bzw. `worker_id`), CSRF-Token, max. 12 Fotos je Einsatz.
- **Login Zentrale:** bcrypt, neue Session-ID, Cookie `Secure`/`HttpOnly`/`SameSite=Strict`, Strict-Mode, HSTS, Abmeldung nach Inaktivität.
- **Formulare:** alle Formulare der Zentrale mit CSRF-Token; keine zustandsändernden GET-Aufrufe gefunden.
- **Downloads:** Dateinamen kommen aus der Datenbank (vom Server erzeugt) oder werden streng geprüft (Sicherungen),
  `nosniff`, Fremdformate als Download, Bilder mit `default-src 'none'`.
- **Mails von außen:** werden als Text angezeigt (HTML entfernt, Links als Text), Ausgabe escaped.
- **SQL:** Prepared Statements; in Abfragen eingesetzte Variablen sind feste Werte des Programms.
- **Webroot:** `private/.htaccess` „Require all denied“, `public/.htaccess` ohne Verzeichnislisten.
- **Repository und Git-Historie:** keine Passwörter, privaten Schlüssel, API-Tokens, Tresor- oder Konfigurationsdateien.
  Gefundene IBANs sind Beispiel-/Testnummern. In den Commits steht als Autor die E-Mail-Adresse des Inhabers (normale Git-Angabe).

## Nicht geprüft

- Verhalten auf STRATO (Webroot-Zuordnung, `.htaccess`-Auswertung, Sperrdatei von `setup.php`, PHP-Version, Logs).
- Aktive Angriffe gegen die Live-Seite (bewusst nicht durchgeführt).
- Abhängigkeiten unter `private/vendor/` auf bekannte Schwachstellen.

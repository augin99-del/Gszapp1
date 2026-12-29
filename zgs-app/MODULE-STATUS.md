# Module – Stand 380

„Lokal geprüft“ = automatische Tests mit synthetischen Daten (PHP 8.3, MariaDB 10.11, Chromium in 390/820/1180/1440 px).
Nichts davon ist ein Test auf STRATO, auf echten Geräten oder mit echten Bank-/Maildaten.

| Modul | Seiten | Stand |
|---|---|---|
| Heute (Tagesansicht) | index.php | **Design v2 dunkel** mit Kacheln (24.12.2026), Diagramme „Erledigt diese Woche“ und Schlüsseldienst-Umsatz 6 Monate, Kästchen „Letzte Mails“ (26.12.2026); lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Woche / Planung / Route / Termine | planner.php, route.php, appointments.php, task.php | **Design-System v1**, Farben dunkel (v2); lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Objekte, Kunden | objects.php (neu), property.php, customers.php, object_import.php | **Design v2** (26.12.2026): Objektname ohne Adresse im Kopf, Kundenliste wie Objektliste, Tippflächen ≥ 44 px; Logik unverändert; lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Regelaufgaben, Helfer, Arbeitsnachweise | recurring.php, workers.php, worklogs.php, worklog_*.php | unverändert; lokal geprüft |
| Portal Mieter/Hausverwaltung | melden.php, portal.php, aussen.js, aussen.css | **Design-System v1** (12/2026); lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Helfer-App (Mitarbeiter) | helfer.php, helfer.js, aussen.css | **Design-System v1** (12/2026); lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Zentrale gesamt (Farben) | zentrale.css, layout.php, manifest.json | **Design v2 dunkel** (24.12.2026): alle Zentrale-Seiten dunkel; Seiten ohne eigene Überarbeitung nur umgefärbt; lokal geprüft in 390/820/1180/1440 px, kein Gerätetest |
| Anfragen, Merkliste, Immobilien | leads.php, notes.php, immobilien.php | **Design v2** (26.12.2026): Tippflächen ≥ 44 px, Hauskarten ohne Adresse, Überschriften normal geschrieben; Test `test_drei_seiten_design_browser` |
| Abfall360 | waste.php, waste_setup.php, waste_export.php (neu) | **geändert:** ein Block je Objekt/Tag/Richtung, ICS/CSV-Export; lokal geprüft. Echte Anbieterabrufe nicht real geprüft; **Design v2** (26.12.2026): ruhige Überschrift, „Tonnen raus heute …“, Tippflächen ≥ 44 px, Einrichtung ohne Objekt mit Hinweis statt Fachtext |
| Mail | mail.php, compose.php, connections.php | **geändert:** Passwort einmal (Vault), Schutzschaltung, neue Liste; **Design v2** (26.12.2026): Filter und Cc/Bcc ≥ 44 px, Abstand unter dem Postfach-Hinweis; lokal geprüft ohne echtes Postfach |
| Eigene Immobilien | estate.php, estate_settlements.php | unverändert; lokal geprüft |
| Mietabgleich (Volksbank) | estate_bank.php | **neu gestaltet:** Konto = Haus, Upload, Dubletten, Monatsübersicht, Zuordnen, Kosten; lokal geprüft ohne echten Export |
| Dokumente | documents.php, document_download.php | unverändert; lokal geprüft |
| SEO | seo.php, seo_export.php, private/seo_grid.php, assets/seo-map.js | **540 Geo-Grid** (DataForSEO, Karte, Automatik, Kostenbremse) über der Search Console; lokal mit nachgestelltem Anbieter geprüft, **keine echte Messung** |
| Bewegung (alle Seiten der Zentrale) | zentrale.css, zentrale.js | **neu** (29.12.2026, Paket 545): Abhaken, rollende Zahl auf „Heute“, Hinweis unten, „Wird gesendet …“, Formularfehler, Platzhalter; lokal geprüft in 390/820/1180/1440 px, normal und mit reduzierter Bewegung (`test_bewegung_browser`); **nicht** am echten iPhone geprüft |
| Claude-Verbindung (früher iPhone-Widget) | widget.php, mcp*.php, private/widget_*.php | Lesen; mit eigenem Recht Aufgaben und Merkliste-Punkte **neu anlegen**; seit 548 je Bereich eigene Rechte für Kalender, Kontoauszüge, Nebenkosten, Baustelle, Vertrieb (29.12.2026, nichts ändern/löschen); lokal geprüft mit nachgestelltem Claude in 390/820/1180/1440 px, **kein echter Verbindungsaufbau, nicht auf STRATO** |
| Einstellungen | more.php (neu), settings.php, connections.php, update.php, system_check.php | neu geordnet; lokal geprüft |
| Sicherung/Update | update.php, backup_download.php (neu), private/db_backup.php, db_restore_cli.php | **neu**; Sicherung → Update → Rücksicherung lokal identisch nachgewiesen |
| Einrichtungsassistent | setup.php | unverändert bis auf Texte; leer/320/370 → 380 lokal geprüft |
| Automation/Cron | private/cron_gesamt.php, automation.php | Bank-Job entfernt; lokal geprüft, STRATO-Cron nicht nachgewiesen |

## Entfernt (Finanzbereich)

Angebote, Rechnungen inkl. Versand/Export/PDF, Offene Posten/Forderungen, Mahnungen, EÜR-Arbeitsgrundlage/Belege,
wiederkehrende Finanzbuchungen, Finanzexporte, Kasse/Anlagen, Geschäftskonto (Sparkasse) inkl. Bankimporten,
Live-Bankanbindung (Enable Banking). Liste: `docs/ENTFERNT-380.md`. Buchhaltung, Angebote und Rechnungen laufen in Lexware Office.

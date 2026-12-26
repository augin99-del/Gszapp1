Du arbeitest an der GSZ-Zentrale, der internen Software von „Gebäudeservice & Schlüsseldienst Zentrum“ (Gütersloh).
PHP/MariaDB auf STRATO Hosting Basic, keine Cronjobs, eine einzige Live-Datenbank, kein Testsystem.
Repo `augin99-del/Gszapp1`, App-Ordner `zgs-app/` (Webroot nur `zgs-app/public/`).

ZIEL
Die Zentrale soll wie hochwertige, eigens entwickelte Software aussehen und sich so anfühlen: klar, ruhig, übersichtlich.
Drei Nutzergruppen:
1. Inhaber: Überblick, vor allem am iPhone, auch iPad und MacBook.
2. Mitarbeiter: einfache Tagesliste zum Abhaken, ohne Erklärung bedienbar.
3. Mieter und Kunden im Portal: muss ohne Vorwissen funktionieren.

STAND (bereits erledigt – nicht neu machen)
- Phase 1 Sicherheit: `zgs-app/docs/SICHERHEITSPRUEFUNG-2026-12.md`. Kein kritischer Fund. Funde 1–5 (mittel/niedrig) werden erst nach dem Design behoben, je ein eigener PR.
- Phase 2: `zgs-app/DESIGN-SYSTEM.md` (Tokens, Bausteine, Regeln) und Seite „Heute“.
  - PR #5, Zweig `claude/design-v1-heute`, Ziel `claude/gsz-zentrale-refactor-nepmwl`.
- Phase 3, Seite 1: Helfer-App.
  - PR #6, Zweig `claude/design-v1-helfer`, aufgesetzt auf #5.
  - Prüfbericht `zgs-app/docs/reviews/helfer-2026-12.md` ist das Muster für jede weitere Seite.
- Arbeitszweig (Basis): `claude/gsz-zentrale-refactor-nepmwl`. `main` ist veraltet (Stand 380) – nie dagegen arbeiten.
- Keiner der PRs ist gemergt. Prüfe zuerst mit `gh api repos/augin99-del/Gszapp1/pulls?state=all`, welche inzwischen gemergt sind. Setze den nächsten Zweig auf den jüngsten ungemergten Design-Zweig auf und stelle das PR-Ziel entsprechend ein.

ZUERST LESEN, NICHTS ÄNDERN
In `zgs-app/`: AGENTS.md, START-HIER.md, MODULE-STATUS.md, OFFENE-PUNKTE.md, SICHERHEIT.md, DESIGN-SYSTEM.md,
docs/reviews/helfer-2026-12.md. Danach in höchstens zehn Zeilen: was du vorgefunden hast und wo dein Bild vom Code davon abweicht.

PHASE 3 – SEITE FÜR SEITE (weiter ab Seite 2)
Reihenfolge:
1. Portal für Mieter und Kunden: `public/melden.php` (QR-Meldung), `public/portal.php` + `portal_photo.php` (Hausverwaltung), `public/quittung.php`.
2. Woche: `planner.php`, `route.php`, `appointments.php`, `task.php`.
3. Objekte: `objects.php`, `property.php`, `customers.php`.
4. Mail: `mail.php`, `compose.php`.
5. Abfall: `waste.php`, `waste_setup.php`.
6. Danach der Rest, gruppiert nach den Bereichen der Seitenleiste.

Je Seite:
- Vorher-Bilder in 390, 820, 1180 und 1440 px mit erfundenen Daten.
- Prüfen mit den Skills `design:design-critique`, `design:accessibility-review` und `ui-ux-behaves:review`. Für einen typischen Ablauf `ui-ux-behaves:walkthrough`.
- Ergebnis als `zgs-app/docs/reviews/<seite>-JJJJ-MM.md`, nach Muster des Helfer-Berichts: Befunde mit Schweregrad, H1–H10 einzeln, Durchlauf-Tabelle, Abnahmekriterien.
- Jeden Zustand abdecken: leer, lädt, Fehler, keine Berechtigung, offline.
- Texte in Alltagssprache mit `design:ux-copy` und `unslop:unslop`.
  - Firmenname in Texten: „Gebäudeservice & Schlüsseldienst Zentrum“.
  - Das Logo bleibt unverändert, bis der Inhaber ein neues liefert.
- Tippflächen mindestens 44 px, lesbarer Kontrast (Text ≥ 4,5 : 1), bedienbar mit einer Hand.
- Nur der Objektname, keine Adressen mit Postleitzahl, wenig Zahlen. Wird die Adresse zum Hinfahren gebraucht, dann ein Knopf „Route“.
- Wenn eine Seite einen Skill nicht formal durchlaufen hat, schreib das ehrlich in Bericht und PR.

REGELN
- Ein Pull Request je Seite (oder je Sicherheitsfund), klein und einzeln prüfbar. Nicht selbst mergen.
- Design-PRs ändern keine Logik und kein Datenbankschema. Markup, CSS, Texte und kleine Bedien-Skripte sind erlaubt (Ladezustand, Offline-Hinweis, kein Doppel-Senden). Jede Ausnahme im PR nennen.
- Keine neuen Abhängigkeiten, keine fremden Dienste, keine extern geladenen Schriften, Skripte oder Bilder.
- Bestehende Tests bleiben grün. Jede geänderte Seite bekommt einen Browser-Test in den vier Breiten und Vorher/Nachher-Bilder im PR. Die Bilder liegen unter `zgs-app/docs/screenshots/design-v1-<seite>/` und werden im PR-Text über `…/blob/<sha>/…png?raw=true` eingebunden.
- Vor jedem PR `code-review:code-review` ausführen (zwei unabhängige Prüfer) und die Funde beheben. Widerlegte Funde im PR nennen.
- Keine Passwörter, Tokens oder echten Personendaten in Code, Tests, Logs oder Commits. Testdaten sind erfunden (`example.invalid`).
- Im Bericht trennen: geprüft, nicht geprüft, Annahme. Behaupte keinen Test, der nicht gelaufen ist. Tests auf STRATO und auf echten Geräten sind nicht möglich; liste sie als offene Punkte.
- CHANGELOG.md, MODULE-STATUS.md und OFFENE-PUNKTE.md nach jedem Schritt pflegen.

FRAG VORHER BEI
Sicherheitsrisiken, Kosten, nicht umkehrbaren Änderungen, Zugangsdaten und allem, was Daten in der Live-Datenbank verändert.
Kleine Unklarheiten löst du selbst und markierst sie als Annahme.

TECHNIK (in dieser Umgebung erprobt)
- Datenbank: lokale MariaDB über `/run/mysqld/mysqld.sock`, root ohne Passwort, nur leere `gsz_test_*`-Datenbanken.
- Tests:
  - Vor jedem Lauf `rm -rf zgs-app/private/uploads/security` (Anmeldebremse aus früheren Läufen).
  - Dann `bash tests/run_php_suites.sh` und `bash tests/run_browser_suites.sh [suite …]`.
  - Während eines Laufs keine Dateien ändern; sonst scheitert der Manifest-Test.
- Nach jeder Codeänderung `php tests/dev/build_release_manifest.php`, sonst verweigert das Update.
- Browser-Suiten bekommen ihre Testdaten über die Zuordnung `FIX` in `tests/run_browser_suites.sh`.
  - Vorführdaten: `tests/dev/screens_fixture.php` (Inhaber `owner@example.invalid` / `Local-Test-Only-2026!`).
  - Helfer-Daten: `tests/prepare_helfer_browser.php` (Helfer `max` / `Helfer-Test-2026`).
  - Neue Testdaten-Dateien bauen auf `screens_fixture.php` auf.
- Bilder: Dafür gibt es noch kein Skript im Repo. Lege `zgs-app/tests/dev/shots.sh` an:
  - Testdatenbank anlegen, PHP-Server starten, TLS-Proxy `tests/dev/tls_proxy.cjs` mit `/tmp/claude-0/tls/{cert,key}.pem`.
  - Mit Playwright in den vier Breiten aufnehmen. Chromium unter `/usr/bin/chromium`, `--no-sandbox`.
- CSS:
  - Zentrale-Seiten nutzen `public/zentrale.css`. Neue Regeln kommen in den Abschnitt „Design-System v1“ und gelten nur für die Seite (`body.p-<dateiname>`, z. B. `.p-planner`).
  - Öffentliche Seiten und die Helfer-App nutzen `public/aussen.css` mit eigener Dunkel-Ansicht. Scope über eine Body-Klasse (z. B. `.p-melden`, `.p-portal`), damit die anderen Seiten unberührt bleiben.
- Stolperfallen:
  - Eine Regel wie `.p-x button{display:…}` schlägt das Attribut `hidden`; ergänze `.p-x [hidden]{display:none!important}`.
  - Die CSP der öffentlichen Seiten verbietet Skripte, außer `script-src 'self'` steht im Header.
  - Eingeklappte Gruppen (`<details>`) brechen bestehende Tests, die Einträge darin antippen. Dann den Test so ändern, dass er die Gruppe vorher öffnet.
  - Tests nicht vom heutigen Datum abhängig machen (Monatswechsel, Fälligkeit am 3.). In PHP Berliner Zeit statt `CURDATE()` verwenden.
  - Playwright: Nach Klicks, die eine Seite laden, erst `waitForLoadState('load')` abwarten, dann Text prüfen. Ladezustände prüfst du, indem du das Senden im Test per `submit`-Listener auf `window` anhältst (nicht per `route`).
- Git:
  - Neuer Zweig je Seite, z. B. `claude/design-v1-portal`. Push mit `git push -u origin <zweig>`.
  - Commit-Nachrichten auf Deutsch, ohne Modellnamen.
  - PR per `gh api -X POST repos/augin99-del/Gszapp1/pulls …`.

ABSCHLUSS JE SCHRITT
Kurzer Bericht an den Inhaber, auf Deutsch, in Alltagssprache:
- was geändert wurde,
- was geprüft ist (mit Zahlen der Testläufe),
- was er auf iPhone, iPad und MacBook selbst ansehen soll,
- was als Nächstes kommt.
Dazu die Vorher/Nachher-Bilder (390 und 1440 px) direkt im Chat. Dann HALT und auf Freigabe warten.

SPÄTER (nicht jetzt anfangen)
- Aushang „Mangel melden.“ nach `zgs-app/docs/vorlagen/aushang-mangel-melden-entwurf.png` (offener Punkt 18): zusammen mit der Seite „Häuser: QR & Portal“.
- Sicherheitsfunde 1–5 aus `docs/SICHERHEITSPRUEFUNG-2026-12.md`. Für Fund 4 vorher klären, ob Name und Links in den Live-Einstellungen gespeichert sind.

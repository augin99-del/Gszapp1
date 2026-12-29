# Changelog

## 29.12.2026 – Mehr mit Claude: fünf weitere Rechte (Paket 548, enthält 547, Schema bleibt 540)
- Kalender (`zentrale:kalender`): `kalender_lesen` bis 62 Tage, `aufgabe_aendern` (verschieben, abhaken, wieder öffnen, Notiz). Schutz vor Überschreiben über den Versionsstand.
- Kontoauszüge (`zentrale:konto`): `kontoauszug_einreichen`, gleicher Weg wie „Kontoauszug hochladen“. Direkt nur bei bestätigter IBAN ohne Auffälligkeiten, sonst Vorschau.
- Nebenkosten (`zentrale:nebenkosten`): Grundlagen lesen, Beleg ablegen, Kostenposition als ungeprüfter Entwurf, Abrechnung als Vorschau. Freigeben und abschließen kann nur der Inhaber.
- Baustelle (`zentrale:bau`) und Vertrieb/Schlüsseldienst (`zentrale:vertrieb`): lesen und eintragen, ohne Kosten, Mails und Löschen.
- Jedes Recht hat auf der Zustimmungsseite einen eigenen Haken, anfangs leer. Bestehende Verbindungen bekommen nichts dazu. Höchstens 100 Änderungen am Tag, Liste „Zuletzt von Claude geändert“ in den Einstellungen, Vermerk im Prüfprotokoll und in der Aufgabe.
- Neue Tests `test_widget_tools`, `test_widget_bank`; `test_widget_write_browser` erweitert.

## 29.12.2026 – Jede Sache einzeln abhaken (Paket 546, Schema bleibt 540)
- Fehler: Hakte man auf „Heute“ einen Einsatz ab (z. B. Mülltonnen), sah das To-do am selben Objekt ebenfalls erledigt aus. Gespeichert war es weiter als offen.
- Jedes To-do am selben Objekt ist jetzt eine eigene Karte direkt nach dem Einsatz, mit eigenem Haken. Ist der Einsatz erledigt, bleibt das offene To-do im Tag stehen, auch nach dem Neuladen.
- Neuer Test `test_einzeln_abhaken_browser`, `test_notes_browser` angepasst. Keine Datenbankänderung, CSS und JavaScript unverändert.

## 29.12.2026 – Design: Bewegungen, die eine Aktion bestätigen (Paket 545, Schema bleibt 540)
- Abhaken (Aufgaben, Merkliste, Einkaufsliste, Mängel): Der Kreis füllt sich grün, der Haken zeichnet sich von links nach rechts (250 ms), danach wird die Karte ruhig blasser. Rückgängig und Serverfehler laufen umgekehrt.
- Kachel „Heute“: Nach dem Abhaken auf „Heute“ rollen die geänderten Ziffern kurz versetzt um („Noch 2 Aufgaben offen, 2 erledigt.“). Beim Öffnen der Seite stehen sie still. Vorher änderte sich die Kachel erst nach dem Neuladen.
- Hinweis unten („… erledigt · Rückgängig“): kommt in 220 ms weich herein und geht in 140 ms weg.
- Mail „Senden“: wird beim Absenden zu „Wird gesendet …“; ein zweites Tippen sendet nicht noch einmal. „Gesendet“ meldet der Server danach wie bisher als grüner Hinweis.
- Fehler im Formular (Pflichtfeld leer, E-Mail unvollständig, zu lang …): roter Rand, ein Satz darunter, was zu tun ist, das erste Feld bekommt den Fokus und wackelt einmal. Ersetzt die kleine Browser-Sprechblase.
- Platzhalter: graue Zeilen bei der Suche (⌘K) und beim Abrufen oder Durchsuchen der Mails, erst wenn es länger als 200 ms dauert.
- Bei „Bewegung reduzieren“ am iPhone wechselt alles sofort, ohne Bewegung. Nur `transform` und `opacity`, keine Bibliothek. Namen und Dauern in DESIGN-SYSTEM.md, Abschnitt 4b „Bewegung“.
- Keine Logik- und keine Datenbankänderung. Neuer Test `test_bewegung_browser` (390 Prüfungen, 4 Breiten, normal und reduziert, Doppeltippen, Serverfehler).

## 29.12.2026 – Claude trägt Aufgaben und Notizen ein (Paket 544, Schema bleibt 540)
- „Trag ein: Montag Amtsgericht anrufen.“ Claude legt die Aufgabe an diesem Tag an. Sie steht dann unter „Heute“ und bleibt fest auf dem Tag (der Planer verschiebt sie nicht). Ohne Tag landet der Text auf der Merkliste.
- Zwei neue Werkzeuge: `aufgabe_anlegen` (Titel, Datum, optional Uhrzeit, Dauer, Notiz, Objekt) und `notiz_anlegen`. Antwort mit einem Satz und Link, z. B. „Eingetragen: Mo 4.1., Amtsgericht anrufen.“
- Nur Neuanlegen. Ändern, Verschieben, Abhaken und Löschen gibt es nicht, auch keine Mails, Kunden, Preise, Verträge oder Finanzen.
- Eigenes Recht `zentrale:aufgaben`, getrennt vom Lesen. Auf der Zustimmungsseite steht in Alltagssprache, was Claude darf, der Haken „Aufgaben und Notizen eintragen“ lässt sich abwählen. Bestehende Verbindungen dürfen weiter nur lesen.
- Grenzen: Objektname muss eindeutig sein (sonst nichts angelegt, passende Namen kommen zurück). Datum von heute bis 12 Monate voraus, nach deutscher Zeit. Gleicher Eintrag innerhalb von 10 Minuten wird nicht doppelt angelegt. Höchstens 50 Einträge am Tag. Längen geprüft, Steuerzeichen entfernt.
- Einstellungen → „Claude-Verbindung“ (vorher „iPhone-Widget“): Schalter „Eintragen ausschalten/einschalten“ (wirkt sofort) und die letzten 20 Einträge von Claude mit Zeit und Link. Im Verlauf der Aufgabe steht „von Claude eingetragen“.
- Der Zweig mit dem Lese-Zugang (19.12.2026) ist jetzt mit dem aktuellen Stand zusammengeführt.
- Tests: neu `test_widget_write` (115 Prüfungen) und `test_widget_write_browser` (43 Prüfungen, 4 Breiten), `test_widget_browser` angepasst.

## 29.12.2026 – Vertrieb: Reiter „Schlüsseldienst“
- Startplan: legt auf Knopfdruck 6 Kontakte (Amtsgerichte, DRK Hausnotruf, Polizei, Feuerwehr, Kreis) und 7 Aufgaben ab dem gewählten Tag an, höchstens eine pro Arbeitstag. Geht genau einmal, alles oder nichts.
- Eigene Kontaktliste, getrennt von den Hausverwaltungen. Fällige Wiedervorlagen stehen unter „Heute“.
- Anschreiben an Gerichtsvollzieher als Mail-Entwurf und als Brief (PDF), einzeln oder alle offenen zusammen. Preise kommen aus den Türöffnungs-Einstellungen, dort neu: „Anfahrt ohne Öffnung“ (40 €).
- Kein Datenbank-Update nötig (Schema bleibt 540). Erkennung über das Feld „Woher bekannt“ („Schlüsseldienst: …“).
- Tests: neu `test_lock_outreach` (21 Prüfungen), `test_sales_browser` erweitert (28).

## 26.12.2026 – Design v2: Anfragen, Merkliste, Immobilien
- Anfragen und Merkliste: Reiter, Knöpfe, aufklappbare Zeilen und das Datumsfeld sind jetzt mindestens 44 px hoch.
- Immobilien: Die Hauskarten zeigen nur den Hausnamen, keine Adresse mit PLZ. „Häuser“ und „Zu erledigen“ stehen in normaler Schreibweise. Die Menüeinträge sind 44 px hoch.
- Neuer Test `test_drei_seiten_design_browser` (104 Prüfungen, 4 Breiten). Funde stehen in `docs/reviews/anfragen-merkliste-immobilien-2026-12.md`.

## 26.12.2026 – Aushang „Mangel melden.“ nach Vorlage
- Der QR-Aushang je Haus (Häuser → „Aushang (PDF)“, auch „Alle Aushänge“) hat den Aufbau aus der Vorlage des Inhabers: großes „Mangel melden.“, echter QR-Code mit Link darunter, drei Schritte, Hinweis „Dringend … 112“, dunkles Band „Türöffnung ab … €“ mit Telefon und Preisen.
- Auf dem Aushang steht nur der Objektname, keine Adresse. Telefon, Türöffnungs-Preise und Freiradius kommen aus den Einstellungen. Ohne Telefon oder Preis entfällt das dunkle Band.
- Weggefallen gegenüber dem alten Aushang: Zeile auf Englisch/Türkisch, Beispiel-Liste, Firmenzeile im Fuß.
- Logo unverändert. Keine neue Schrift (Fettdruck über Kontur der vorhandenen DejaVu-Schrift).
- Test: `test_service` (+1 Prüfung: ohne Telefon/Preise, langer Objektname).

## 26.12.2026 – Verträge: neuer Vertrag nach Kündigung
- Fehler behoben: Nach einem gekündigten oder beendeten Vertrag öffnete „Neuer Vertrag“ (auch aus einem angenommenen Angebot) wieder den alten Vertrag. Jetzt entsteht ein neuer Entwurf, der alte bleibt unverändert erhalten. Ein laufender Vertrag (Entwurf, versendet, aktiv) wird wie bisher wiederverwendet, es entstehen keine Doppelten.
- Objektseite: Bei gekündigtem oder beendetem Vertrag gibt es den Knopf „Neuen Vertrag anlegen“.
- Tests: `test_contracts` (+3 Prüfungen), `test_contracts_browser` (+5 Prüfungen: kündigen, neuer Entwurf, alter bleibt).

## 26.12.2026 – Heute: Kästchen „Letzte Mails“
- Unten in der rechten Spalte von „Heute“ (am iPhone ganz unten) stehen die 3 neuesten Mails aus dem Posteingang mit Absender, Betreff und Uhrzeit. Ungelesene sind fett mit grünem Punkt, für Screenreader mit „Ungelesen:“. Ein Tipp öffnet die Mail, „Alle“ öffnet Mail.
- Nur lesende Abfrage, die Mail wird dadurch nicht als gelesen markiert (erst beim Öffnen, wie bisher). Leer: „Noch keine Mails im Posteingang.“
- Neuer Test `test_heute_mail_browser` (44 Prüfungen, 4 Breiten).

## 26.12.2026 – Abfall im Design v2
- Überschrift „Nächste Abholungen“ normal statt in Großbuchstaben, Objektauswahl breiter, alle Bedienelemente am iPhone ≥ 44 px.
- Unter jeder Abholung steht „Tonnen raus heute, 26.12. · rein morgen, 27.12.“, vorher „Raus Heute, 26.12. · rein Morgen“.
- Weiterblättern heißt „Spätere Abholungen“ bzw. „Frühere Abholungen“, vorher nur „Spätere“.
- Die Kalender-Einrichtung ohne gewähltes Objekt zeigte den Fachtext „Objekt und Migration360 erforderlich.“ auf weißer Seite. Jetzt führt sie zurück zur Abfall-Seite, mit dem Hinweis „Bitte zuerst ein Objekt wählen: Abfallkalender richtest du beim Objekt ein.“
- Neuer Test `test_abfall_design_browser` (104 Prüfungen, 4 Breiten). Keine Datenlogik und kein Schema geändert.

## 26.12.2026 – Mail im Design v2 (kleiner Schritt)
- Die Mail-Seiten waren schon neu gestaltet und sind im dunklen Stil gut lesbar. Geändert wurde nur, was die Prüfung fand: Die Filter „Alle / Ungelesen / Wichtig“ und „Cc / Bcc“ waren am iPhone 36 px hoch und sind jetzt 44 px. „Postfach einrichten“ klebt nicht mehr an der Ordner-Überschrift.
- Neuer Test `test_mail_design_browser` (127 Prüfungen; Liste, Nachricht, Neue Mail, Gesendet, leere Suche; 4 Breiten). Keine Logik geändert.

## 26.12.2026 – Objekte, Objektseite und Kunden im Design v2
- Objektseite: Unter dem Objektnamen steht nur noch der Kunde, keine Adresse mit Postleitzahl mehr. Für „Route“ wird die Adresse weiter genutzt.
- Objektseite: Überschriften normal geschrieben statt in Großbuchstaben, alle Knöpfe und Links am iPhone mindestens 44 px hoch.
- Objekte: oben nur „+ Neuer Kunde mit Objekt“ und „+ Objekt“. „Häuser: QR-Meldung & Portal“, „Mieter-Meldungen“ und „Bestandsobjekte übernehmen“ stehen als Links unter der Liste.
- Kunden: Seite heißt „Kunden“ und ist aufgebaut wie die Objektliste. Kontaktzeile ohne lose Trennpunkte, „Archiviert“ als Schild, leere Suche erklärt sich. Beim Kunden stehen seine Objekte nur mit Namen. „Letzte Änderungen“ ist eingeklappt und zeigt deutsche Ortszeit statt UTC.
- Neuer Test `test_objekte_design_browser` (110 Prüfungen, 4 Breiten). Keine Logik und kein Schema geändert.

## 26.12.2026 – Heute: zwei kleine Diagramme in der rechten Spalte
- „Erledigt diese Woche“: Säulen Mo–So mit der Zahl erledigter Aufgaben je Tag, heute hervorgehoben. Ein Satz vergleicht mit der letzten Woche bis zum gleichen Wochentag.
- Schlüsseldienst: unter Umsatz und Einsätzen der Umsatz der letzten 6 Monate als Säulen, laufender Monat hervorgehoben. Wie die Zahlen-Kacheln nur ab 1024 px (am Handy ausgeblendet).
- Nur lesende Abfragen auf vorhandene Spalten (`tasks.completed_on`, `lock_jobs`), kein neues Schema, keine Bibliothek: das SVG erzeugt PHP. Für Screenreader steht jede Zahl zusätzlich in einer versteckten Tabelle.
- Neuer Test `test_heute_diagramme_browser` (4 Breiten); Testdaten um erfundene erledigte Aufgaben und Einsätze ergänzt.

## 26.12.2026 – Test Geo-Grid nicht mehr vom Datum abhängig (nur Test)
- `test_seo_grid`: Die Prüfung „nach erreichter Monatsgrenze keine neue Messung“ vergleicht jetzt die Anzahl der Messungen vorher und nachher. Vorher verglich sie die echte Datenbank-Uhrzeit mit einem gespielten Datum und schlug seit dem 10.12.2026 immer fehl. Programm unverändert.

## 19.12.2026 – Lese-Zugang für das iPhone-Widget (Schema bleibt 540, keine Migration)
- Neue Seite Einstellungen → iPhone-Widget: Verbindung mit Claude für 15 Minuten freigeben, letzte Nutzung sehen, jederzeit trennen.
- Claude liest über `mcp.php` nur: Tagesplan heute/morgen (Objektname, Tätigkeit, Uhrzeit), Zahl überfälliger Aufgaben und von ungelesenen Mails Absendername, Betreff, Zeit. Keine Adressen, Notizen, Mailtexte, Anhänge, Finanzen. Keine Schreibfunktion.
- Nach einem Abruf laufen Mailabruf und Tagesaufgaben wie beim Öffnen der Zentrale nach (gleich gedrosselt), sofern der Server das nach der Antwort erlaubt (FastCGI); sonst bleibt es beim Wecker.
- `.htaccess`: Anmelde-Schlüssel an PHP durchreichen, zwei Standard-Adressen unter `/.well-known/`.

## 24.12.2026 – Zentrale im dunklen Stil (Design v2, nur Darstellung)
- Alle Seiten der Zentrale haben einen dunklen Hintergrund mit ruhigen Glasflächen; Leisten oben und unten als dunkles Glas.
- „Heute“: farbige Kacheln für den Tag (offen/erledigt mit Fortschritt), neue Anfragen, offene Mieter-Meldungen und Aufgaben von Vortagen. Jede Kachel führt zur passenden Seite. Die Zahlen berechnete die Seite schon vorher.
- Grüne Hauptknöpfe mit weißer Schrift (5,3:1); Texte auf dunklem Grund mindestens 4,5:1. Ausdrucke bleiben hell.
- Helfer-App und Mieter-Portal bleiben hell (eigenes Stylesheet). Logo unverändert auf weißem Grund.
- iPhone-Statusleiste und App-Symbol-Start dunkel (theme-color, manifest.json).
- iPhone und iPad hoch: untere Leiste schwebt als abgerundete Leiste, der aktive Bereich ist hell hervorgehoben.

## 05.12.2026 – Woche, Tag, Route und Termine nach Design-System v1 (nur Darstellung)
- Woche: vergangene freie Tage in einer Zeile, farbiger Punkt je Art (Reinigung, Abfall, Außenanlage, Winter, Termin) wie auf „Heute“.
- Tag: Fahrplan-Linie wie auf „Heute“.
- Route und Termine in Alltagssprache; keine privaten Ortsangaben in den Feldern; Termine als „Heute, 5.12.“ bzw. „Mo, 7.12.“ statt „2026-12-05“.
- Tippflächen ≥ 44 px, Knöpfe mit besserem Kontrast. Gemeinsame Funktion `gszTaskKind()` für die Art einer Aufgabe (gleiche Regeln wie bisher).

## 05.12.2026 – Portal für Mieter und Hausverwaltungen nach Design-System v1 (nur Darstellung)
- QR-Meldeseite und Hausverwaltungs-Portal zeigen nur den Objektnamen, keine Adresse mit Postleitzahl.
- Ohne Netz: Hinweis, nichts wird gesendet, die Eingaben bleiben stehen; mit Netz einfach noch einmal senden.
- Portal: Satz „2 offene Meldungen.“ statt Zahlenkacheln, Knopf „Als erledigt markieren“ mit Ladezustand, kein Doppel-Senden.
- Ungültiger Link: „Dieser Link gilt nicht mehr.“ mit nächstem Schritt; „Schadensmeldung“ normal statt in Großbuchstaben; grüne Knöpfe mit besserem Kontrast.

## 03.12.2026 – Helfer-App nach Design-System v1 (nur Darstellung, Schema bleibt 540)
- Kopf mit Firmenname, „Abmelden“ als schlichter Textknopf; Begrüßung mit Datum und „Noch N Aufgaben offen.“
- Jede Aufgabe zeigt ihren Zustand oben: „Offen“, „Läuft seit 9:42 Uhr“, „Erledigt um …“; erledigte Aufgaben eingeklappt am Ende.
- Statt Adresse mit Postleitzahl ein Knopf „Route“ (öffnet die Karten-App).
- Foto vorher/nachher: eine große Fläche je Foto; nach der Aufnahme lädt es von selbst hoch und zeigt „✓ 1 Foto“.
- Vor „Fertig“ steht, was noch fehlt (offene Checklisten-Punkte, kein Foto nachher).
- Beim Senden zeigt der Knopf, dass er arbeitet, und sendet nicht doppelt; ohne Netz erscheint ein Hinweis und die Knöpfe sind gesperrt.
- Kleines Skript `public/helfer.js` (nur eigene Datei, nichts von außen); ohne JavaScript funktioniert alles wie bisher.

## 02.12.2026 – Design-System v1 und Seite „Heute“ (nur Darstellung, Schema bleibt 540)
- Neu: `DESIGN-SYSTEM.md` – benannte Werte für Farben, Schrift, Abstände, Rundungen, Schatten und feste Bausteine.
- „Heute“: Datum als Satz („Heute ist …“), statt vier Zahlenkacheln ein Satz mit Fortschrittsbalken; „Braucht
  Aufmerksamkeit“ steht vor dem Tagesplan, „Jetzt erledigen“ offen, „Diese Woche“ und „Zur Info“ eingeklappt; der Tag
  als Fahrplan (Linie mit einem Punkt je Einsatz); Überschriften ohne Großbuchstaben; alle Tippflächen ≥ 44 px;
  gefüllte grüne Knöpfe mit ausreichendem Kontrast; Umsatz- und Website-Zahlen am Handy ausgeblendet.

## 01.12.2026 – Sicherheitsprüfung (keine Codeänderung)
- Bericht `docs/SICHERHEITSPRUEFUNG-2026-12.md`: kein kritischer oder hoher Fund; 1 mittel, 4 niedrig, 2 Hinweise.

## 01.12.2026 – Google Maps: Aufgaben aus der Messung (Schema bleibt 540)
- Neue Karte „Was du jetzt tun kannst“ auf der Seite Google-Sichtbarkeit: Das Messgebiet wird in Mitte + 8 Himmelsrichtungen geteilt; die bis zu 3 schwächsten Bereiche (weniger als die Hälfte der Messungen in den Top 3, alle Suchbegriffe zusammen) bekommen konkrete Schritte:
  - Bewertungen sammeln: Kunden aus dem Bereich, die noch nicht gefragt wurden (Schlüsseldienst-Einsätze der letzten 6 Monate über den Einsatzort, aktive Verträge über die Objektadresse) – mit Knopf „Per WhatsApp bitten“.
  - Stadtteil-Seite anlegen bzw. vorhandene Seite mit Foto/Bericht ergänzen.
  - Beitrag im Google-Unternehmensprofil mit Bezug zum Stadtteil.
  - Abstand zum Ersten dort: Name und Bewertungszahl aus der Messung, verglichen mit deiner.
- „Erledigt“ blendet einen Schritt 4 Wochen aus; ist der Bereich danach noch schwach, kommt er wieder.
- Unter „Erweitert → Bereiche und Stadtteile“ trägst du je Himmelsrichtung die Stadtteile ein (keine Geodaten von außen).
- „Heute“ zeigt unter „Diese Woche“: „Google Maps diese Woche: N Aufgaben für …“.
- Die Seite Google-Sichtbarkeit stößt jetzt auch die Maps-Automatik an (vorher nur „Heute“).
- Fehleranzeige statt weißer Seite bei schweren PHP-Fehlern (Diagnose GSZ_FATAL mit Datei und Zeile).
- Abrechnung: Einzelposten aus der Merkliste, die du z. B. am 1. Dezember für den November abhakst, bleiben im November als erledigt stehen und tauchen im Dezember nicht noch einmal auf (vorher zählte das Datum des Abhakens).
- Tests unabhängig vom Monatswechsel gemacht (Abrechnung, Mieten-Fälligkeit am 1./2. des Monats).

## 30.11.2026 – Geo-Grid mit automatischer Messung (Schema 540)
- Seite „Google-Sichtbarkeit“: oben neu „Google Maps – deine Positionen“, darunter unverändert die Search Console, unten „Erweitert“.
- Messraster (Vorgabe 7 × 7 Punkte, 1 km Abstand, höchstens 121) um einen Mittelpunkt; je Punkt und Suchbegriff fragt die Zentrale über DataForSEO (Standard-Warteschlange) die Google-Maps-Ergebnisse ab.
- „Welcher Eintrag bist du?“: eigener Betrieb wird nur über place_id/cid erkannt; danach werden alle Messungen neu ausgewertet.
- Karte (Leaflet lokal, OpenStreetMap-Kacheln mit Quellenhinweis), Rückfall auf ein Farbraster; je Punkt Position und „die 3 davor“; Wettbewerber, Verlauf, Kennzahl „Anteil Top 3“ mit Veränderung.
- Automatik ohne Cronjob (Auftrag „geogrid“ beim Öffnen, höchstens alle 10 Minuten): wöchentlich/14-täglich/monatlich/aus.
- Kostenbremse (Vorgabe 2000 Abfragen pro Monat ≈ 1,20 $), Doppel-Schutz, offene Läufe nach 24 h „teilweise“; Schutzschaltung bei abgelehnter Anmeldung.
- Zugang unter Einstellungen → Verbindungen → DataForSEO (nur im Tresor). Systemstatus: Zeile „Ausgehende HTTPS-Abfragen“.
- CSV-Import der Handmessungen bleibt unter „Erweitert“; importierte Messungen unverändert.
- Hinweis: Die gleiche Funktion liegt als „390“ im Pull Request #4 gegen `main`. Für diesen Stand ist sie als 540 eingebaut; das 390-Paket nicht auf einen Server mit Stand über 380 spielen.







## 30.11.2026 – Aufräum-Paket (Schema bleibt 530)
- Seitenleiste in drei Gruppen: Kunden & Vertrieb · Objekte & Schließtechnik · Team & Firma; unten „Einrichtung · Hilfe“.
- „Heute“: Hinweise sortiert nach „Jetzt erledigen“, „Diese Woche“, „Zur Info“ mit Anzahl.
- Neue Seite „Einrichtung“: Checkliste, was noch fehlt (Firmendaten, Wecker, Push, Postfach, Sicherung, Helfer-Infos, QR-Aushänge, Verträge, Mitarbeiter, Helfer-Zugänge, Unterweisungen, Hausverwaltungen, Untergrenze, AV-Verträge, geschätzte Fristen) – je Punkt „Erledigen“. Hinweis auf „Heute“ ausblendbar.
- Neue Seite „Hilfe“: Kurzanleitung je Bereich und druckbare „Anleitung Helfer-App“ für Mitarbeiter.

## 30.11.2026 – Einrichtung mit den Angaben des Inhabers (Schema bleibt 530)
- Einmalig beim ersten Öffnen von „Heute“: Firmenname „Gebäudeservice Zentrum“, Verträge/Kalkulation netto + 19 % USt, Google-Unternehmensprofil, Schließanlagen-Bestellung direkt bei BKS, Anfahrt 15 km inklusive + 1 €/km, Bürozeiten Mo–Fr 8–17 und Sa 9–12 (keine Bereitschaft nötig), Festpreise Mieterwechsel (Endreinigung 249 €, Zylindertausch inkl. Zylinder 119 €, Übergabeprotokoll 59 € – netto), 10 übliche Fristen mit geschätzten Daten. Nur leere bzw. alte Standardwerte werden gesetzt; eigene Einstellungen bleiben.
- Bereitschaft: Samstags-Bürozeit einstellbar; Sonntag ganztags.
- Vorstellungs-Mail an Hausverwaltungen enthält den Link zu den Google-Bewertungen.

## 29.11.2026 – Paket 7 Firma & Risiko (Schema 530)
- Neue Seite „Firma“ (Bereiche → Firma).
- Fristen-Center: Versicherungen (Betriebshaftpflicht inkl. Schlüsselverlust, Kfz), HU/TÜV, Leasing-Ende, Prüfungen (Elektrogeräte, Leitern, Feuerlöscher), Berufsgenossenschaft, Kammer – Vorlagen mit üblichen Intervallen, Betrag, Policen-Nr., Dokument (PDF/Foto). „Erledigt → nächste“ rückt wiederkehrende Fristen weiter. Erinnerung auf „Heute“ und per Push „Fristen“ (beim Eintritt ins Erinnerungsfenster und am Fälligkeitstag).
- AV-Vertrag (Art. 28 DSGVO) für Hausverwaltungen: Muster-PDF je Kunde mit den Maßnahmen, die die Zentrale tatsächlich umsetzt; per Mail-Entwurf verschicken, „unterschrieben zurück“ vermerken. Unterauftragsverarbeiter und Maßnahmen anpassbar.
- Statusseite: Ampel für Wecker, Mail-Abruf, Push, Datensicherung, Speicher, Datenbank, DWD-Warnung. Bei Problemen mit Mail, Sicherung, Speicher oder Datenbank einmal täglich Push „Systemüberwachung“ und Hinweis auf „Heute“.

## 29.11.2026 – Paket 6 Vertrieb (Schema 520)
- Neue Seite „Vertrieb“ (Bereiche → Vertrieb).
- Hausverwaltungen: Liste mit Ansprechpartner, Objektzahl, Status (neu → kontaktiert → Gespräch → Angebot → Kunde / kein Interesse), Wiedervorlage und Verlauf. Einfügen direkt aus Excel. „Diese Woche dran“ (fällige Wiedervorlagen, dann noch nie kontaktierte – größte zuerst) steht auch auf „Heute“.
- Pro Eintrag: Anrufen/WhatsApp/Mail, Kontakt festhalten (nächste Wiedervorlage automatisch in 14 Tagen), Mail-Vorlagen „Vorstellung“, „Nachfassen“, „Nach dem Gespräch“ als Entwurf, Angebot erstellen – wird es angenommen, steht der Eintrag auf „Kunde“.
- Bewertungen: 4 Wochen nach Vertragsbeginn erscheint der Kunde mit WhatsApp-/Mail-Bitte um eine Google-Bewertung.
- Preisanpassung: Prozent, Stichtag (mind. 6 Wochen), Begründung → Schreiben je Vertrag als PDF und Mail-Entwurf; am Stichtag trägt der Wecker die neuen Preise in die Verträge ein. Nur Unternehmer-Verträge mit Preisklausel; Verbraucher bleiben außen vor.
- Empfehlungen: wer hat wen empfohlen, Anfragen „über Empfehlung“ werden nachgefragt, Danke-Erinnerung mit WhatsApp-Text, Rangliste.
- Tests: Prüfhilfen für „muss abgelehnt werden“ in fünf Testdateien korrigiert (hätten Fehler verschluckt) – alle weiterhin grün.

## 29.11.2026 – Paket 5 Team (Schema 510)
- Neue Seite „Team“ (Bereiche → Team): Übersicht aller Mitarbeiter mit Einarbeitung, Unterweisungs-Stand, Abwesenheit und wer gerade Bereitschaft hat.
- Bewerbungen: Das Karriere-Formular der Website landet automatisch als Bewerbung (nicht mehr als Anfrage; bisherige Karriere-Anfragen werden beim Update übernommen). Status neu → kontaktiert (Wiedervorlage) → Probetag (Termin im Kalender, Einladung als Mail-Entwurf) → eingestellt (legt Mitarbeiter/Subunternehmer an) oder abgesagt (Absage-Entwurf, Löschung nach 6 Monaten).
- Mitarbeiter-Akte: Einarbeitungsliste (10 Punkte), Objekt-Einweisungen, Unterweisungen mit Wiederholung (Pflicht: Arbeitsschutz, Reinigungsmittel; weitere freiwillig), Unterschriftenliste als PDF, Stundenzettel je Monat als PDF.
- Objektseite: „Für Helfer: Zugang & Besonderheiten“ – erscheint in der Helfer-App bei jedem Termin.
- Abwesenheit (Urlaub/Krank): betroffene Termine mit Vorschlag (wer kennt das Objekt, wer hat am wenigsten verplant) – „Alle umverteilen“ mit einem Klick.
- Bereitschaftsplan: Dienste eintragen, Lücken außerhalb der Bürozeit werden auf „Heute“ gemeldet, Türöffnung zeigt „Einsatz per WhatsApp weitergeben“ an den Diensthabenden.
- „Heute“: neue Bewerbungen, Rückrufe, Probetage, Abwesenheiten mit offenen Terminen, fällige Unterweisungen, Bereitschaftslücken.

## 29.11.2026 – Paket 4 Steuerung (keine Datenbank-Änderung, Schema bleibt 500)
- Neue Seite „Steuerung“ (Bereiche → Steuerung, Suche „Rentabilität“, Mehr).
- Kennzahlen je Monat mit Vorjahr: wiederkehrender Monatsumsatz aus aktiven Verträgen, Kunden, neue Verträge/Kündigungen, Angebotsquote, erfasste Stunden, erledigte Termine, Schlüsseldienst-Umsatz (abgeschlossene Einsätze), neue Anfragen, Reaktionszeit.
- Rentabilität je Objekt (3 Monate): Vertragsumsatz ÷ (Helfer-App-Zeiten bzw. geplante Dauer + Fahrzeit je Einsatztag) = €/Stunde, Ampel gegen deine Untergrenze. Hinweis auf „Heute“ vom 1. bis 7., wenn Objekte darunter liegen.
- Kapazität: verplante gegen verfügbare Stunden für 4 Wochen, Warnung ab 85 % / Überbuchung über 100 %.
- Preis-Rechner: Minuten je Einsatz × Einsätze + Fahrt → Mindestpreis pro Monat bei deiner Untergrenze.
- Reaktionszeit (Meldung eingegangen → übernommen/erledigt) je Hausverwaltung und als Zeile im Monatsbericht-PDF.
- Annahmen einstellbar: Untergrenze €/h (sonst Stundensatz aus der Kalkulation), 15 Min. Fahrt je Einsatztag, 30 Min. Standarddauer, 40 Wochenstunden.

## 29.11.2026 – Paket 3 Schließanlagen & Mieterwechsel (Schema 500)
- Je Objekt eine Schließanlage (Standard BKS): Anlagen-Nr., wo die Sicherungskarte liegt, Zylinder mit Maßen A/I, Schlüsselgruppen, Schließplan zum Ankreuzen, Schließplan als PDF.
- Nachbestellung nur mit Auftraggeber und geprüfter Sicherungskarte: Bestellschein (PDF) für den Fachhandel, Status bestellt → geliefert → übergeben (Schlüsselanzahl wird erhöht), Hinweise auf „Heute“.
- Mieterwechsel-Paket: Angebot an die Hausverwaltung (Endreinigung, Zylindertausch, Übergabe – Festpreise einstellbar) + Aufgaben am Termin + Übergabeprotokoll (PDF).
- Angebote: Vorlage „Rundum-Paket für Hausverwaltung“.

## 29.11.2026 – Paket 2 Türöffnung (Schema 490) + Website-Check
- Türöffnung in 3 Schritten auf dem Handy: Preis am Telefon (Tarif nach Uhrzeit, Wochenende, NRW-Feiertag; Anfahrt außerhalb 15 km), vor Ort Berechtigung + Preis mit Unterschrift VOR Arbeitsbeginn, Abschluss mit Quittung (PDF-Link 90 Tage), WhatsApp mit Quittung und Bewertungsbitte, Mail-Entwurf.
- Nachfassen „Sicherheits-Check“ nach 7 Tagen nur mit ausdrücklicher Einwilligung; Hinweis bei nicht abgeschlossenen Einsätzen.
- Website: Paderborn, Herford, Beckum versprechen keine „30 Minuten“ mehr; Ortsauswahl entsprechend; Skript v3.

## 29.11.2026 – Paket 1 Einsatz-Nachweis (Schema 480)
- Checklisten je Objekt (für jeden Einsatz oder je regelmäßiger Arbeit), abhakbar in der Helfer-App; nicht abgehakte Punkte stehen im Nachweis.
- Helfer melden Mängel mit Foto direkt aus dem Einsatz (erscheint unter Meldungen und im Portal der Hausverwaltung).
- Streuprotokoll: Winterdienst-Aufgaben in der Helfer-App mit geräumt/gestreut, Streumittel, Flächen, DWD-Warnung; Frist bis 06:00 (einstellbar), Einsätze ab 04:30; Einträge von Hand; PDF je Objekt und Saison.
- Monatsbericht mit Checklisten und Streuprotokoll; Seite „Leistungsnachweise“: je Hausverwaltung eine Mail mit PDF je Objekt, am 1. des Monats automatisch vorbereitet (nie automatisch gesendet).

## 28.11.2026 – Abrechnungsliste (Schema 470), Mail-Links
- Abrechnung je Monat: aktive Verträge (monatlich, jährlich im Startmonat, je Einsatz × erledigte Regeltermine), einmalige Angebotsposten, „Rechnung offen“ inkl. Schlüsseldienst; je Kunde „In Lexware erstellt“ abhaken; CSV; Hinweise auf fehlende Preise/Verträge; Heute/Push vom 1. bis 15.
- Mails: Links blau und anklickbar, Linkziele aus HTML-Mails bleiben erhalten, einzelne Mail neu vom Server laden.

## 28.11.2026 – Datensicherung, Angebote, Schlüssel (Schema 460)
- Datensicherung automatisch jede Nacht (Wecker, ab 2 Uhr), 14 Stück aufbewahrt, Seite „Datensicherung“ mit Download; Hinweis auf Heute/Push, wenn 3 Tage keine Sicherung oder 30 Tage nicht heruntergeladen.
- Angebote: aus Anfrage oder Objekt, Positionen mit Abrechnungsart, PDF, „Per E-Mail senden“ (Mail-Entwurf mit Anhang), Nachfassen nach 3 und 7 Tagen, Annahme legt Kunde, Objekt und Vertragsentwurf mit Preis an.
- Verträge: „Per E-Mail senden“ mit PDF im Anhang.
- Schlüssel: Bestand je Objekt mit interner Nummer, Ausgabe/Rückgabe, Verlauf, verloren/gefunden, Quittungen (Kunde ↔ Büro, Büro → Mitarbeiter), Hinweise bei langer Ausgabe und bei Vertragsende.
- Anfrage selbst erfassen: Feld „Firma / Hausverwaltung“.

## 27.11.2026 – Verträge je Objekt (Schema 450), Immobilien-Jahresübersicht
- Beim Anlegen eines Objekts erstellt die Zentrale automatisch einen Vertragsentwurf (Kunde, Objekt, Leistungen aus den regelmäßigen Arbeiten).
- Vertragsseite: Unternehmer/Verbraucher (Verbraucher automatisch max. 24 Monate, 1 Monat Frist, Widerrufsbelehrung), Preis, Laufzeit, Besonderes, PDF.
- Status Entwurf → versendet → aktiv → gekündigt/beendet; Erinnerung auf „Heute“ 60 Tage vor Kündigungsfrist und bei unbeantworteten Verträgen.
- Übersicht „Verträge“ mit Firmendaten für den Vertragskopf und „Entwürfe für Objekte ohne Vertrag anlegen“.
- Immobilien: Jahresübersicht für den Steuerberater (Drucken, CSV); CSV-Exporte lassen negative Zahlen als Zahl.

## Gestaltung und Kunde beim Objekt (26.11.2026)
- Zentrale im Markenauftritt der Website: grüner aktiver Menüpunkt, ruhigere Karten, Begrüßung und Kennzahlen auf Heute, farbige Kante je Arbeitsart (Reinigung, Tonnen, Außen, Winter, Termin)
- Meldeformular: Name und Telefon sind Pflicht (auch serverseitig geprüft), keine Meldungsnummer mehr (Bestätigung und Portal)
- Meldeformular für Mieter: grüner Kopfbereich mit Haus, Linien-Symbole statt Emojis, Notfall-Knopf, fester Senden-Knopf
- Neues Objekt: Kunde (z. B. Hausverwaltung) gleich mit anlegen; Kontaktdaten auch als Ansprechpartner am Objekt

## 440 – Push und Glättewarnung (26.11.2026)
- Push-Benachrichtigungen (Web Push, eigene VAPID-Schlüssel, Verschlüsselung RFC 8291, kein Fremddienst): neue Anfragen, Mieter-Meldungen, Glätte-/Schneewarnungen; je Art abschaltbar; Geräteverwaltung und Testnachricht (Mehr → Benachrichtigungen)
- Weitere Push-Arten mit Schaltern: Frost-Hinweis, „Mein Tag“ (morgens), Tonnen für morgen (abends), Termin-Erinnerungen, fehlende Mieten, neue Mails, Systemüberwachung (private/push_digest.php)
- DWD-Warnungen über api.brightsky.dev (ohne Schlüssel, höchstens alle 15 Min.): Karte auf Heute; Glätte/Glatteis/Schnee → Push und Winterdienst-Aufgaben (nachfragen/automatisch/aus) für Objekte mit Regelaufgabe „Winterdienst“; Frost nur als Hinweis
- „Wecker“ tick.php mit geheimem Schlüssel für externe Aufrufe (z. B. cron-job.org) – ersetzt den fehlenden STRATO-Cronjob: Wetter, Mailabruf, Anfragen, Regelaufgaben
- App-Manifest und Service Worker (nur Push, kein Cache)
- Migration 440 (push_subscriptions, push_events, weather_alerts; Marker 440_push), 83 Tabellen; Tests test_push.php, test_push_browser.cjs

## 430 – Service-Stufe (25.11.2026)
- Mieter-Meldungen per QR-Code: geheimer Link je Haus, Formular ohne Anmeldung/Cookies mit Foto (ohne Standortdaten neu gespeichert), Begrenzung je Haus, Aushang-PDF mit QR-Code; in der Zentrale „Mieter-Meldungen“, Übernahme als To-do, Hinweis auf Heute
- Portal für Hausverwaltungen: geheimer Link je Objekt mit erledigten Arbeiten, Fotos, Meldungen, nächsten Terminen; Monatsbericht als PDF
- Helfer-App (/helfer.php): eigener Zugang je Mitarbeiter, nur eigene Aufgaben, Start/Fertig, Vorher-/Nachher-Fotos, Sperre nach 5 Fehlversuchen, kein GPS
- Schlüsseldienst-Einsätze: Erfassung in Sekunden, Umsatz je Monat/Ort/Kanal, 12-Monats-Balken, Rechnung → Erinnerung in der Merkliste, Bewertung per WhatsApp, aus Anfragen übernehmbar
- Preisrechner Treppenhausreinigung: Sätze unter Website einstellbar, öffentlicher Endpunkt web_calc.php (aus, bis eingeschaltet)
- Seite „Häuser: QR & Portal“ (haeuser.php): alle Häuser auf einen Blick, einrichten/erneuern/abschalten je Haus, „für alle einrichten“, alle Aushänge in einem PDF
- Meldungs-Portal: die Hausverwaltung sieht nur noch Mieter-Meldungen ihres Hauses und hakt sie selbst ab (keine Arbeiten/Termine/Fotos von Arbeiten mehr im Portal)
- Mieter-Meldungen in der Zentrale: abhaken, wieder öffnen, löschen; neues Meldeformular mit Kacheln und Foto-Vorschau, neuer Aushang
- Anfragen löschen (Spam): Website-Anfragen kommen beim nächsten Mail-Abruf nicht wieder, Personendaten werden entfernt
- Bewertungskarten 85 × 55 mm mit QR-Code als Druck-PDF; QR-Erzeuger ohne Fremdbibliothek (private/qr.php)
- Migration 430 (additiv, Marker 430_service), 80 Tabellen; Tests test_service.php, test_service_browser.cjs

## 420 – Anfragen, Notdienst-Status, Website-Zahlen (25.11.2026)

- Migration 420 (`leads`, `web_events`, `app_settings`; additiv, Marker `420_anfragen`).
- „Anfragen“ (Mail-Bereich / Mehr): Formular-Mails der Website („Neue Website-Anfrage …“) werden beim Öffnen von
  Heute/Anfragen automatisch übernommen (einmalig je Mail); Status Neu → Kontaktiert → Angebot → Auftrag/Abgesagt,
  Anrufen/WhatsApp/Mail mit einem Tipp, „Als Aufgabe für heute“, Notiz, Anfragen selbst erfassen.
- Bewertung per WhatsApp: bei Aufträgen ein Tipp → WhatsApp mit fertigem Text und Google-Bewertungslink; auch ohne Anfrage.
- Heute: „N neue Anfragen“ und Notdienst-Schalter (Jetzt frei / Im Einsatz mit Rückrufzeit, läuft nach 2 h ab).
- Öffentlich für die Website: `web_status.php` (Status, CORS nur für die eigene Website) und `web_track.php`
  (cookiefreie Tageszähler: Seite, Aufruf/Anrufen/WhatsApp/Formular – keine IP, keine Kennung).
- „Website“ (Mehr → Online): Aufrufe, Kontakt-Tipps und Seiten, die Kontakte bringen (7/30/90 Tage).
- Neue Mail aus einer Anfrage mit vorausgefülltem Empfänger.
- Tests: `test_leads.php`, `test_leads_browser.cjs`.

## 410 – Bauprojekte (24.11.2026)

- Migration 410 (`projects`, `project_contractors`, `project_trades`, `project_files`, `project_events`, `project_costs`,
  `project_items`; rein additiv, Marker `410_projekte`). Ein Update spielt fehlende Stufen 390/400 mit ein.
- Mehr → „Bauprojekte“ (Navigation: Immobilien): Projekt je Haus mit Start, Fertigstellung, Budget; typische Gewerke einer
  Sanierung per Klick. Je Projekt: Übersicht (Fortschritt, Kosten gegen Budget, offen zu zahlen, Mängel, Bauzeitenplan,
  nächste Termine, Gewährleistung), Gewerke (Handwerker, Zeitraum, Budget, Status mit einem Tipp, Gewährleistung bis),
  Termine (erscheinen automatisch in Woche/Heute; Löschen sagt den Termin ab), Kosten (Angebote/Rechnungen mit PDF,
  bezahlt/angenommen – nur Übersicht, Buchhaltung bleibt in Lexware), Mängel & To-dos je Wohnung mit Foto (abhaken ohne
  Neuladen), Fotos & Dokumente (vorher/während/nachher), Handwerker-Liste für alle Projekte.
- „Heute“ erinnert an bald fällige Handwerkerrechnungen, überfällige Mängel und Gewährleistungen, die in 60 Tagen enden.
- Woche/Tag: regelmäßige Arbeiten (z. B. Treppenhausreinigung) erscheinen vorab als „vorgesehen“.
- Tests: `test_projects.php`, `test_projects_browser.cjs`, `test_recurring_preview.php`.

## 400 – Ferienwohnung: Airbnb- und Booking-Kalender planen die Reinigung (23.11.2026)

- Migration 400 (`stay_units`, `stay_calendars`, `stay_cleanings`; rein additiv, Marker `400_ferienwohnung`).
  Ein Update spielt 390 und 400 zusammen ein, falls 390 noch fehlt.
- Objektseite → „Ferienwohnung“: Check-out/Check-in/Dauer (Standard 10:00, 15:00, 60 Min.) und die iCal-Export-Links
  von Airbnb und Booking.com eintragen. Links werden verschlüsselt gespeichert (Schlüssel in `private/secrets/stay.key`),
  nur Host und letzte 4 Zeichen werden angezeigt. Abruf nur von exakt bekannten Airbnb-/Booking-Hosts per HTTPS.
- Reinigung am Abreisetag um Check-out-Zeit, fest an diesem Tag (auch am Wochenende). Kommt am selben Tag ein neuer
  Gast: dringend, „neue Gäste 15:00“. Dieselbe Buchung in beiden Kalendern zählt einmal. Airbnb: nur „Reserved“,
  gesperrte Tage nicht. Booking.com: alle Einträge (der Export unterscheidet Buchung und Sperre nicht).
- Storno/Verschiebung: offene künftige Reinigung wird entfernt bzw. angepasst; erledigte und von Hand gelöschte
  bleiben, wie sie sind. Schlägt ein Abruf fehl, gilt der letzte bekannte Stand (es wird nichts gelöscht).
- Abruf automatisch beim Öffnen von „Heute“ (höchstens stündlich) oder per „Jetzt abrufen“; Systemstatus-Zeile
  „Ferienwohnung-Kalender“. Gespeichert werden nur An-/Abreisedaten, keine Gastnamen, Telefonnummern oder Codes.
- Eigene Reinigungen fragen beim Abhaken nicht „Rechnung nötig?“.
- Tests: `test_stays.php`, `test_stays_browser.cjs` (synthetische Kalender, kein Airbnb-/Booking-Kontakt).

## 390 – Merkliste: To-dos und „Rechnungen offen“ (23.11.2026)

- Neue Tabelle `quick_notes` (Migration 390, rein additiv, Marker `390_notizen`). Einspielen über „Sicherung und Update“
  (Sicherung + Passwort, wie bei 380). Alle vorhandenen Daten bleiben unverändert.
- „+ Notieren“ (Handy oben in der Kopfzeile, Computer unten rechts): To-do oder „Rechnung offen“ in einem Feld notieren.
  Das Objekt wird aus dem Text erkannt (auch mit kleinen Tippfehlern und „Str.“); bei zwei Objekten in derselben
  Straße entscheidet die Hausnummer, sonst wird nicht geraten. Wann: Irgendwann, Heute, Morgen, Diese Woche oder Datum.
  Optional Material, Notiz-Zeile und Foto.
- To-dos erscheinen auf „Heute“ (überfällig, heute, ohne Datum) und auf der Objektseite; Abhaken ohne Neuladen.
- „Rechnungen offen“: reine Erinnerung, die Rechnung selbst entsteht weiter in Lexware. „Heute“ zeigt
  „N Rechnungen noch schreiben“. Nach dem Abhaken einer einmaligen Arbeit (To-do oder Aufgabe im Tagesplan) fragt die
  Zentrale „Rechnung nötig?“ – ein Tipp auf „Rechnung merken“ trägt sie ein (je Arbeit nur einmal). Regel- und
  Abfallaufgaben fragen nicht.
- Einkaufsliste: Material offener To-dos, abhaken = besorgt.
- Erledigte Einträge bleiben 30 Tage sichtbar und werden danach nur ausgeblendet.
- Behoben: Die Zahl ungelesener Mails im Menü wurde nie angezeigt (Seitenrahmen hatte keine Datenbankverbindung mehr).
- Auf Tour mitnehmen: Offene To-dos stehen im Tagesblock des nächsten Einsatzes am selben Objekt („Mitnehmen“,
  einzeln abhakbar). Oben auf dem Tag „Für heute mitnehmen“ mit dem nötigen Material. In der Woche steht jedes To-do
  nur beim ersten passenden Einsatz („+ … mitnehmen“). To-dos mit Datum erst ab diesem Datum.
- Tests: `test_notes.php` (Migration 380→390, Objekterkennung, Listen), `test_notes_browser.cjs`.

## 380 – Korrekturen nach der Umstellung auf STRATO (22.11.2026)

- Update-Seite: genaue Strukturdiagnose; geschütztes „Angleichen“ für die Spalten, die STRATO im älteren Zeichensatz
  utf8mb3 angelegt hatte (Inhalte unverändert). Neue Updates legen diese Spalten ausdrücklich in utf8mb4 an.
- Update-Seite: Bestätigungsfeld wurde als runder Erledigt-Knopf dargestellt – behoben.
- Mail: „Verbindung testen“ erkennt den Gesendet-Ordner (z. B. „Sent Items“, „Gesendete Objekte“) und ersetzt einen
  gespeicherten Ordner, den es im Postfach nicht gibt. Fehlt eine Gesendet-Kopie, wird der Grund angezeigt.
- Mail: „Abrufen“ meldete mit der PHP-IMAP-Erweiterung immer 0 neue Nachrichten, weil diese das Suchkriterium
  „UID n:*“ nicht kennt. Jetzt werden alle UIDs gelesen und lokal gefiltert; Fehler werden nicht mehr als leerer Ordner
  gewertet. Test gegen einen lokalen Mailserver (Dovecot, synthetische Nachrichten), nicht gegen das echte Postfach.
- Mail: Eine Nachricht über 15 MB (oder eine nicht lesbare) blockierte den Abruf aller neueren Mails
  („Nachricht nicht lesbar oder zu groß“). Sie wird jetzt ohne Inhalt mit Absender, Betreff und Hinweis aufs Webmail
  übernommen; der Abruf läuft weiter. Beide Abrufwege gegen lokalen Dovecot getestet.
- Ohne Cronjob: Beim Öffnen von „Heute“ (höchstens stündlich) und „Mail“ (höchstens alle 5 Minuten) laufen die
  Hintergrundaufgaben bzw. der Mailabruf automatisch. `cron_mail.php` als Cron-Einstieg ohne Parameter.
- Mail-Bereich neu gestaltet: deutsche Ordnernamen in fester Reihenfolge, Filter Ungelesen/Wichtig, Vorschauzeile,
  Kennzeichen für Objekt/Aufgabe, Lesen mit klarem Kopf und Aktionen (Antworten, Weiterleiten, Archivieren, Löschen),
  „Aufgabe daraus machen“, iPad quer/Mac zweispaltig, Öffnen markiert als gelesen. Neue Mail: ein Bildschirm,
  „Senden“ in einem Schritt mit Rückfrage, mehrere Anhänge, Alltagssprache statt SMTP-Status. Sicherheitslogik
  (kein doppelter Versand, Prüfung der Gesendet-Kopie) unverändert. Wochenvorschlag-Hinweis nur noch auf „Heute“.
- Abfall-Seite neu gestaltet: neue Termine mit Objekt, Adresse und Tagesliste in deutscher Schreibweise, ein Haken,
  „Übernehmen“ bzw. „Nur speichern, keine Aufgaben“; Hinweise in Alltagssprache statt IDs; nächste Abholungen je Tag
  mit Raus/Rein; Einrichten, Abruf und Dateiimport eingeklappt. Der Hinweis auf „Heute“ öffnet direkt die Prüfung und
  verschwindet, sobald die Vorschau abgelaufen ist. Prüf- und Schutzlogik (wasteApply) unverändert.
- Abfall: „Übernehmen“ bei automatischem Kalender bestätigt auch die Verbindung (Meldung kam sonst immer wieder);
  nur die jüngste offene Vorschau je Kalender wird angezeigt.
- Objekte: „Regelmäßige Arbeiten“ direkt am Objekt (z. B. Treppenhausreinigung wöchentlich) – auch schon beim Anlegen
  eines neuen Objekts; Pausieren/Fortsetzen; nach dem Anlegen öffnet sich die Objektseite.
- Objektseite neu gestaltet: Schnellzugriff (Route, Anrufen, Aufgabe, Arbeitsnachweise), Hinweise, „Anstehend“ als
  Blöcke mit Tag (Abhaken bleibt auf der Seite), regelmäßige Arbeiten, nächste Abholung, Objektdaten eingeklappt,
  „Zuletzt erledigt“ und Änderungen in Alltagssprache (deutsche Zeit statt UTC/Rohdaten).
- Abhaken ohne Neuladen: Der Haken sitzt sofort, die Seite bleibt an ihrer Stelle, kurze Rückmeldung
  „… erledigt – Rückgängig“ (6 Sekunden). Ohne JavaScript oder bei Unklarheit wird wie bisher normal gesendet; der
  Server prüft unverändert Anmeldung, CSRF und Bearbeitungsstand. Systemstatus zeigt, ob alle Programmdateien da sind.
- Google Search Console angebunden (kostenlos, nur lesen): Dienstkonto-Schlüssel verschlüsselt im Vault, täglicher
  Abruf beim Öffnen; Seite „Google-Sichtbarkeit“ mit Klicks, Anzeigen, Suchbegriffen, Ø-Position und Trend, neuen und
  verlorenen Begriffen. CSV-Rangmessungen bleiben eingeklappt erhalten. Systemstatus: „Google Search Console“ statt
  „SEO-Onlineabruf“; fehlgeschlagene Abfallabrufe nennen Objekt und Grund.

## 380 – Zentrale verschlankt (20.11.2026)

### Entfernt
- Finanzblock vollständig: Angebote, Rechnungen inkl. Versand/Export/PDF, Offene Posten/Mahnungen, EÜR/Belege,
  wiederkehrende Finanzbuchungen, Finanzexporte, Kasse/Anlagen, Geschäftskonto Sparkasse inkl. Importen,
  Live-Bankanbindung. 24 Tabellen, 34 Programmdateien, zugehörige Navigation, Kacheln, Cron-Job, Einstellungen, Tests.
  Details: docs/ENTFERNT-380.md.

### Neu / geändert
- **Sicherung und Update**: Datenbanksicherung als `.sql.gz` zum Herunterladen; Update 370 → 380 im Browser nur mit
  frischer Sicherung; Rücksicherung per phpMyAdmin oder `private/db_restore_cli.php`.
- **Mietabgleich** für zwei Volksbank-Konten: Konto = Haus, Volksbank-CSV und CAMT automatisch erkannt, überlappende
  Uploads ohne Dubletten, Upload-Protokoll, Monatsübersicht je Haus (vollständig/teilweise/fehlt mit Betrag und Datum),
  Zuordnen mit einem Tipp, Kostenvorschläge mit Bestätigung, Hinweis ab dem 10.
- **Abfall**: ein Block je Objekt, Tag und Richtung; Neuzusammensetzen bei Terminverschiebung (auch automatisch),
  erledigte Blöcke bleiben; Zusammenführung bestehender Einzelaufgaben; ICS/CSV-Export.
- **E-Mail**: Passwort einmal eintragen (verschlüsselter Vault), gilt für Empfang, Versand und Cron; Schutz vor
  wiederholten Fehlanmeldungen; Passwort ändern und Zugang löschen in der Oberfläche.
- **Oberfläche**: ein Stylesheet (`zentrale.css`), sechs Hauptpunkte, Startseite = heute, Blöcke statt Tabellen,
  Objektnamen ohne Adresse, Technik unter Einstellungen, iPhone/iPad/Mac-Layouts. Alte Stylesheets entfernt.
- **Doku** auf neun Dateien konsolidiert, Historie in docs/archiv.
- Release-Kennung `COMPLETE380`, Schema 380 (62 Tabellen).

## 370 und älter
Siehe docs/archiv/CHANGELOG-FINAL.md, docs/archiv/CHANGELOG-ABFALL360.md, docs/archiv/CHANGELOG.md.

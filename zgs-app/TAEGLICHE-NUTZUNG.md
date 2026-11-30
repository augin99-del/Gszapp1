# Tägliche Nutzung

Tipp fürs iPhone: Zentrale in Safari öffnen → Teilen → „Zum Home-Bildschirm“. Dann startet sie wie eine App.

## Heute

Die Startseite ist der heutige Tag: ein Block je Objekt und Tätigkeit, in der geplanten Reihenfolge.

- **Haken tippen** = erledigt. Nochmal tippen (unter „Erledigt“) = wieder offen.
- **Verschieben** = „Auf morgen“ oder ein Datum wählen.
- Objektname tippen = Notiz, Zuordnung, Verlauf der Aufgabe.
- Darunter steht nur, was Aufmerksamkeit braucht: fehlende Miete, fehlender Kontoauszug, neue Mails, offene Aufgaben
  von Vortagen, neue Abfuhrtermine zum Bestätigen.

## Woche

Sieben Tage auf einen Blick. Tag antippen = Tagesansicht. Unter „Planung“: Woche neu vorschlagen lassen
(wird erst nach „Vorschlag übernehmen“ wirksam), Regelaufgaben von Hand anlegen, Tonnen-Termine als Kalender (ICS)
oder Tabelle (CSV) exportieren.

## Tonnen (Abfall)

Werden an einem Objekt am selben Tag mehrere Tonnen abgeholt, gibt es **einen** Block, z. B.
„Restmüll und Biotonne rausstellen“ – und am Abholtag einen zweiten Block „… zurückstellen“.
Ein Haken erledigt den ganzen Block. Verschiebt der Entsorger eine einzelne Tonne (z. B. Feiertag), setzt die Zentrale
die Blöcke beim nächsten Kalenderabgleich neu zusammen; bereits erledigte Blöcke bleiben unverändert.

**Neue Abfuhrtermine** (Mehr → Abfall, oder der Hinweis auf „Heute“): Die Zentrale zeigt Objekt, Abholadresse und die
Termine je Tag („Mo, 30.11. · Papiertonne, Gelbe Tonne“). „Adresse und Termine stimmen“ anhaken → **Übernehmen** legt
die Blöcke an; „Nur speichern, keine Aufgaben“ übernimmt die Termine ohne Blöcke (z. B. für eine Testadresse).
Stehen oben Hinweise (z. B. bisherige Termine fehlen im neuen Kalender), werden die Termine zunächst ohne Aufgaben
übernommen und unter „Nächste Abholungen“ einzeln mit „… freigeben“ bestätigt. Einrichten, Abruf von Hand und
Kalenderdateien (ICS/CSV) liegen eingeklappt unter „Kalender einrichten und abrufen“.

## Immobilien – Kontoauszug am 10. jedes Monats

Ab dem 10. erinnert die Startseite, solange für ein Konto in diesem Monat noch kein Auszug hochgeladen ist.

1. **Volksbank-Onlinebanking** (Browser am Mac oder App) öffnen → Vermieterkonto des Hauses wählen → **Umsätze**.
2. Zeitraum: ab dem Tag des letzten Uploads (oder einfach „letzte 60 Tage“) bis heute.
   Überschneidungen sind kein Problem – bereits vorhandene Umsätze werden erkannt und nicht doppelt gezählt.
3. **Exportieren → Format „CSV“** wählen und speichern. (Falls angeboten, geht auch der Kontoauszug als
   **CAMT.053** (XML). Nicht CAMT.052 und nicht PDF wählen.)
4. Zentrale → **Immobilien** → „Kontoauszug hochladen“ → beim richtigen Haus die Datei wählen → „Hochladen und prüfen“
   → Übersicht ansehen → **Übernehmen**.
5. Dasselbe für das zweite Konto.

> Hinweis: Bei der Entwicklung lag kein echter Volksbank-Export vor. Die Zentrale erkennt die übliche
> VR-Banking-CSV (Spalten „Buchungstag“, „Betrag“, „Name Zahlungsbeteiligter“, „Verwendungszweck“, „IBAN Auftragskonto“ …)
> auch mit abweichenden Spaltennamen, älterem Format mit Soll/Haben-Spalte und Windows-Zeichensatz. Sollte der erste
> echte Export nicht erkannt werden, zeigt die Zentrale eine klare Meldung und übernimmt nichts.

Danach im Monatsbild:

- Je Mieter: **Vollständig**, **Teilweise** (mit offenem Betrag), **Fehlt** oder **Noch nicht fällig** – mit Betrag und Datum.
- **Eingänge zuordnen**: Die Zentrale schlägt den Mieter vor (Name, Zahlername, IBAN, Betrag, Monat im Text).
  „Zuordnen“ tippen; der Betrag wird auf Kaltmiete, Betriebs- und Heizkosten verteilt. Mehrere eindeutige Vorschläge
  gehen mit einem Tipp. Nichts wird ohne dich gebucht.
- **Ausgaben**: Abbuchungen werden als Kosten des Hauses vorgeschlagen (Kategorie aus früheren Zuordnungen oder
  Stichworten wie „Grundsteuer“). Kategorie prüfen → „Bestätigen“.
- Neuer Monat: „Sollmieten für … anlegen“ tippen (einmal pro Monat und Haus).
- Zahlt jemand anderes für einen Mieter (Partner, Amt): unter „Zuordnungshilfen für Mieter“ den Namen eintragen.

Einmalig nach dem Update: jedes Konto seinem Haus zuordnen („Konto = Haus“).

## Mail

- **Posteingang** öffnet sich zuerst; neue Mails holt die Zentrale beim Öffnen selbst (höchstens alle 5 Minuten),
  „Abrufen“ (Pfeilsymbol) holt sofort. Die anderen Ordner (Gesendet, Entwürfe, Archiv, Spam, Papierkorb) über den
  Ordnernamen oben. Filter: Alle · Ungelesen · Wichtig.
- **Mail lesen:** Antworten, Weiterleiten, Archivieren, Löschen (Papierkorb). Darunter: **Objekt oder Kunde zuordnen**
  und **Aufgabe daraus machen** (Titel aus dem Betreff, Datum, Objekt – erscheint danach auf „Heute“/„Woche“).
  Auf iPad quer und Mac stehen Liste und Mail nebeneinander.
- **Neue Mail:** An, Betreff, Text, Anhänge (mehrere möglich), dann **Senden** – mit einer kurzen Rückfrage, an wen.
  „Als Entwurf sichern“ hebt die Mail auf; Entwürfe stehen unter „Neue Mail“.
Das Postfach-Passwort wird nicht mehr abgefragt. Lehnt das Postfach das Passwort ab (z. B. nach einer Änderung bei
STRATO), erscheint eine klare Meldung mit dem Weg zum Neueintragen; bis dahin versucht die Zentrale keine weitere
Anmeldung, damit das Postfach nicht gesperrt wird.

## Mehr

Abfallkalender, Regelaufgaben, Termine, Route, Arbeitsnachweise, Helfer, Kunden, Dokumente, Häuser/Mieter/Verträge,
Nebenkostenabrechnung, SEO und **Einstellungen** (E-Mail einrichten, Sicherung und Update, Systemstatus, Arbeitswoche).

## Sicherung

Mehr → Einstellungen → Sicherung und Update → „Sicherung jetzt erstellen“ → herunterladen. Empfehlung: einmal im Monat
und vor jedem Update. Die Sicherung umfasst die Datenbank; hochgeladene Originale (`private/uploads/`) bei Bedarf
zusätzlich per SFTP sichern.

## Sichtbarkeit bei Google Maps (Mehr → SEO)

Einmal einrichten:
1. Einstellungen → Verbindungen → **Google-Maps-Messung (DataForSEO)**: API-Login und API-Passwort aus dem
   DataForSEO-Konto eintragen, dann „Verbindung testen“ (kostet nichts).
2. SEO-Seite → **Gebiet einrichten**: In Google Maps lange auf den eigenen Standort tippen, die Koordinaten oben
   antippen (kopiert) und einfügen. Die Zentrale legt 7 × 7 Punkte im Abstand von 1 km an und misst
   „Schlüsseldienst“, „Schlüsselnotdienst“, „Türöffnung“ und „Hausmeisterservice“.
3. **Jetzt messen** (zeigt vorher Abfragen und Kosten). Nach ein paar Minuten die Seite erneut öffnen.
4. Einmalig **„Das bin ich“** beim eigenen Eintrag antippen.

Danach misst die Zentrale wöchentlich von selbst, sobald du „Heute“ oder die SEO-Seite öffnest. Oben steht, an wie
vielen Punkten du unter den ersten drei bist. Ein Punkt auf der Karte zeigt, wer dort vor dir steht. Unter „Erweitert“
liegen Gebiet, Suchbegriffe, Monatsgrenze und der CSV-Import.


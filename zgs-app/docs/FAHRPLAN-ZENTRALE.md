# Fahrplan GSZ-Zentrale (Stand 29.11.2026)

**Ziel:** Die Zentrale trägt einen Betrieb, der **ohne den Inhaber im Tagesgeschäft** läuft –
erste Adresse für Hausverwaltungen im Kreis Gütersloh (Gebäudeservice + Schließtechnik aus einer Hand,
rund um die Uhr, lückenloser Nachweis) und Schlüsseldienst mit Vertrauensvorsprung.

**Erledigt bis Stand 470:** Objekte, Regelaufgaben, Woche/Heute, Helfer-App (Zeiten, Fotos), Abfall, QR-Meldungen +
HV-Portal, Monatsbericht, Anfragen, Angebote (Nachfassen, Annahme → Vertrag), Verträge (PDF, Fristen),
Abrechnungsliste (Lexware), Schlüssel, Push + Wecker, DWD-Winterwarnung, Datensicherung, Immobilien, Ferienwohnung,
Bauprojekte, Mail mit anklickbaren Links.

---

## Spielregeln (gelten für jedes Paket)

1. **Ein Paket nach dem anderen.** Nächstes Paket erst, wenn das vorige hochgeladen und kurz im Alltag benutzt wurde.
2. Jedes Paket: PHP- und Browser-Tests grün, Screenshots, Release-Manifest, Commit, **ein ZIP mit allem seit dem letzten
   hochgeladenen Stand** + LIESMICH. Datenbank-Änderungen nur additiv (eigene Migration), Update einmal über die Zentrale.
3. Keine Finanzbuchhaltung in der Zentrale – Rechnungen bleiben in Lexware.
4. Keine Zugangsdaten, Bank- oder echten Personendaten in Code, Tests oder Git. Fakten und Annahmen getrennt.
5. Rechtliche Texte (Verträge, Protokolle, Belehrungen) sind Muster – vor Verwendung prüfen lassen.
6. Gefundene Stolperfallen werden im laufenden Paket mit behoben.

---

## Paket 1 – Einsatz-Nachweis (Schema 480) · *Qualität sichtbar machen* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Checklisten je Objekt | Punkte je Regelaufgabe („Geländer feucht“, „Kellerlicht prüfen“); Helfer hakt in der App ab |
| Streuprotokoll | Winterdienst-Einsatz: Uhrzeit, Helfer, Flächen, Streumittel, Wetter (DWD), Foto; Saison-PDF je Objekt |
| Mängel durch Helfer | Foto + Text in der App → Meldung im Objekt → auf Wunsch sofort als Mail-Entwurf an die HV |
| Leistungsnachweis | Monats-PDF je Objekt/HV (Termine, Zeiten, Checklisten, Fotos, Mängel, Streuprotokoll) → Mail-Entwurf mit Anhang am 1. des Monats |

**Fertig, wenn:** ein Helfer einen Termin mit Checkliste und Foto abschließt, ein Winterdienst-Einsatz als Protokoll erscheint,
und am Monatsersten je HV ein fertiger Mail-Entwurf mit Nachweis-PDF bereitliegt.

## Paket 2 – Schlüsseldienst-Ablauf (Schema 490) · *häufigster Fall, rechtlich abgesichert* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Preis am Telefon | Ort + Art eingeben → Preis nach Uhrzeit/Wochenende/Feiertag (NRW) + Anfahrt > 15 km |
| Vor Ort | Preisbestätigung mit Unterschrift auf dem Handy **vor** Arbeitsbeginn, Vermerk Berechtigung geprüft, Foto Tür |
| Abschluss | Zahlart, Quittung als PDF per WhatsApp/Mail, Bewertungsbitte, Eintrag in Schlüsseldienst-Umsatz |
| Nachfass-Angebot | 7 Tage später „Sicherheits-Check / Zylinder mit Ziehschutz“ (nur mit Einwilligung) |
| Website-Check | Standortseiten (Paderborn, Bielefeld, Herford, Beckum, Oelde …): Anfahrtszeit/-preis ehrlich angeben |

**Fertig, wenn:** ein kompletter Einsatz vom Anruf bis zur Quittung auf dem iPhone in unter einer Minute Tipparbeit läuft.

## Paket 3 – Schließanlagen & Mieterwechsel (Schema 500) · *Alleinstellungsmerkmal* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Schließplan je Objekt | Zylinder/Türen, Schlüssel je Wohnung, Sicherungskarten-Nr. (ohne Adresse am Schlüssel), Hersteller |
| Nachbestellung | Schlüssel/Zylinder nachbestellen mit Berechtigungsnachweis der HV, Status bis Übergabe |
| Mieterwechsel-Paket | Endreinigung + Zylindertausch + Übergabeprotokoll als Festpreis-Angebot, Termine automatisch |
| HV-Komplettpaket | Angebotsvorlage „Rundum“ (Treppenhaus, Hausmeister, Winter, Tonnen, Schließanlage, 24/7-Notdienst für Mieter) |

**Fertig, wenn:** eine HV „Mieterwechsel Whg. 3“ beauftragt und Angebot, Termine, Zylindertausch und Protokoll aus einer Aktion entstehen.

## Paket 4 – Steuerung (ohne Datenbank-Änderung, Schema bleibt 500) · *wissen, was sich lohnt* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Rentabilität je Objekt | Ist-Stunden (Helfer-App) + Fahrzeit gegen Vertragspreis → €/Stunde, Ampel, Untergrenze für Angebote |
| Monats-Kennzahlen | wiederkehrender Monatsumsatz, Kunden, Kündigungen, Angebotsquote, Stunden, Schlüsseldienst-Umsatz, Vorjahr |
| Reaktionszeit | Meldung eingegangen → erledigt, je HV/Objekt; als Zahl im Monatsbericht |
| Kapazität | verplante vs. freie Stunden je Woche, Warnung bei Überbuchung |

**Fertig, wenn:** auf einer Seite sichtbar ist, welche Objekte unter der Untergrenze liegen und ob ein neuer Auftrag noch passt.

*Umsetzung:* Seite „Steuerung“ (Kennzahlen mit Vorjahr, Rentabilität 3 Monate, Kapazität 4 Wochen, Preis-Rechner), Reaktionszeit im Monatsbericht-PDF, Hinweis auf „Heute“ (1.–7.) bei Objekten unter Untergrenze. Annahmen (Untergrenze €/h, Fahrzeit je Einsatztag 15 Min., Standarddauer 30 Min., 40 Wochenstunden) sind einstellbar.

## Paket 5 – Team (Schema 510) · *Betrieb ohne Inhaber* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Bewerbungen | Karriere-Formular → Zentrale, Status, Rückruf, Probetag-Termin |
| Einarbeitung | Objektinfos für Helfer (Zugang, Besonderheiten, Fotos), Einarbeitungsliste |
| Unterweisungen | Arbeitsschutz/Leiter/Maschinen je Mitarbeiter mit Wiederholungs-Erinnerung |
| Stundenzettel | Monats-PDF je Helfer (Grundlage Lohnbüro) |
| Abwesenheit | Urlaub/Krank → betroffene Termine + Vorschlag zur Umverteilung |
| Bereitschaftsplan | Wer hat nachts/am Wochenende Schlüsseldienst-Bereitschaft; Website-Status, Push an Diensthabenden |

**Fertig, wenn:** ein Helfer eine Woche ausfällt und alle seine Termine mit zwei Klicks umverteilt sind.

*Umsetzung:* Seite „Team“ (Übersicht, Bewerbungen, Abwesenheit, Bereitschaft), Mitarbeiter-Akte, Bewerbung mit Probetag im Kalender und Mail-Entwürfen; Website-Karriereformular landet als Bewerbung (keine Website-Änderung nötig). Abgesagte Bewerbungen werden nach 6 Monaten gelöscht. Push an Diensthabende nicht möglich (Push nur an Inhaber-Geräte) – stattdessen „Einsatz per WhatsApp weitergeben“ auf der Türöffnung.

## Paket 6 – Vertrieb (Schema 520) · *systematisch Hausverwaltungen gewinnen* · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| HV-Liste | alle Hausverwaltungen im Kreis: Ansprechpartner, Objektzahl, Status, Wiedervorlage, Mail-Vorlagen |
| Bewertungen Gebäudeservice | 4 Wochen nach Vertragsbeginn Erinnerung „Bewertung erbitten“ (WhatsApp/Mail) |
| Preisanpassung | jährlich: Schreiben an alle Verträge mit Klausel, Frist laut Vertrag, neuer Preis in Vertrag/Abrechnung |
| Empfehlungen | wer hat wen gebracht, Dankeschön-Erinnerung |

**Fertig, wenn:** jede Woche auf „Heute“ steht, welche 2–3 Hausverwaltungen dran sind, und die Preisanpassung für alle Verträge mit einem Durchgang erledigt ist.

*Umsetzung:* Seite „Vertrieb“ (Hausverwaltungen mit Import aus Excel, Wiedervorlage, Verlauf, 3 Mail-Vorlagen, Angebot → bei Annahme „Kunde“; Bewertungen; Preisanpassung; Empfehlungen). Die HV-Liste trägt der Inhaber selbst ein – keine Kontaktdaten aus fremden Quellen im Code. Preisanpassung nur für Unternehmer-Verträge mit Klausel (≥ 6 Wochen Vorlauf, Hinweis auf Kündigungsrecht ab > 5 %); Verbraucher-Verträge nur per neuem Angebot. Neue Preise trägt der Wecker am Stichtag ein.

## Paket 7 – Firma & Risiko (Schema 530) · ✅ geliefert 29.11.2026

| Baustein | Inhalt |
|---|---|
| Fristen-Center | Versicherungen (inkl. Schlüsselverlust), TÜV/Inspektion, Leasing, Geräteprüfungen, Gewerbe – Erinnerung 30 Tage vorher, Dokumente |
| AV-Vertrag | Vorlage Auftragsverarbeitung für HV (Mieterdaten/Schlüssel) |
| Statusseite | Wecker, Mail, Push, Sicherung, Speicher – Ampel + Push bei Ausfall |

*Umsetzung:* Seite „Firma“ (Fristen mit Vorlagen, Dokument, „Erledigt → nächste“, Erinnerung auf „Heute“ + Push „Fristen“; AV-Vertrag je Kunde als PDF/Mail-Entwurf mit Status; Statusseite mit Ampel, Push „Systemüberwachung“ einmal täglich bei Problemen). Prüf-Intervalle in den Vorlagen sind übliche Werte; AV-Vertrag ist ein Muster.

## Geo-Grid (Schema 540) · ✅ geliefert 30.11.2026

*Umsetzung:* Google-Maps-Messung im Raster über DataForSEO, Karte, „Das bin ich“, Automatik „geogrid“, Kostenbremse. Offen: erste echte Messung, Abgleich von 3 Punkten von Hand, iPhone-Test (OFFENE-PUNKTE.md).

*Ergänzt 01.12.2026:* „Was du jetzt tun kannst“ – schwache Bereiche → Bewertungs-Bitten an Kunden aus dem Stadtteil, Stadtteil-Seite, Profil-Beitrag, Abstand zum Ersten.

## Paket 8 – Technik · ✗ gestrichen (Entscheidung Inhaber 30.11.2026)

| Baustein | Inhalt |
|---|---|
| Update ohne Cyberduck | Zentrale lädt signierte Pakete selbst (Quelle vorher gemeinsam festlegen) |
| Dateien sichern | monatliches ZIP der Fotos/Belege zum Herunterladen |
| Helfer-App offline | Termine/Fotos ohne Netz (Keller), Übertragung später |

---

## Offene Entscheidungen (vor dem jeweiligen Paket)

- ~~Paket 1~~: entschieden – Winterdienst muss **bis 06:00 Uhr** erledigt sein (einstellbar), Einsätze werden für 04:30 eingeplant; Helfer-App vorhanden, Inhaber trägt eigene Einsätze von Hand ein.
- ~~Paket 2~~: Annahme bis zur Entscheidung des Inhabers – 1,00 €/km über 15 km, auf 5 € gerundet; in der Zentrale einstellbar. Entfernungstabelle sind Richtwerte zum Prüfen.
- ~~Paket 3~~: Hersteller **BKS** (Standard, je Anlage änderbar). Bestellweg des Herstellers nicht behauptet – Bestellschein mit Anlagen-Nr., Berechtigung, Maßen für den Fachhandel.
- ~~Paket 5~~: Grundsatz Inhaber wird Unternehmer mit Team – umgesetzt; Unterweisungsfristen (jährlich, Ersthelfer 2 Jahre) mit Fachkraft für Arbeitssicherheit abgleichen.
- ~~Paket 8~~: entfällt – Updates weiter per ZIP/Cyberduck.

## Reihenfolge und Takt

1 → 2 → 3 → 4 → 5 → 6 → 7 → 8. Jedes Paket einzeln liefern. Dringendes aus dem Alltag (Fehler, Wünsche) hat immer Vorrang
und kommt ins nächste Paket.

# Design-System v1 – GSZ-Zentrale (Stand 02.12.2026)

Abgeleitet aus dem vorhandenen Stylesheet, nicht neu erfunden. Die Farbwelt bleibt: dunkle Seitenleiste
(Anthrazit), weiße Flächen auf hellem Grau, Grün aus dem Logo als einzige Akzentfarbe. Systemschrift (SF Pro auf
iPhone/Mac), keine geladenen Schriften, keine fremden Skripte oder Bilder.

Umgesetzt ist es zuerst auf **einer** Seite: „Heute“ (`public/index.php`, CSS-Abschnitt „Design-System v1“ am Ende von
`public/zentrale.css`, Regeln mit `.p-index`). Die übrigen Seiten stellen in Phase 3 Seite für Seite um.

## 1. Bestandsaufnahme (Audit)

| Bereich | Befund vorher |
|---|---|
| Ebenen | `zentrale.css` überschreibt sich in drei Schichten (Grundlage, „Gestaltung 11/2026“, „Premium-Rahmen“). Die wirksamen Werte standen nirgends zusammen. |
| Farben | 23 benannte Werte, daneben **rund 150 feste Farbwerte** im Code (z. B. 8 × `#c2410c`, 8 × `#b42318`, 10 × `#1f5e1c`). |
| Schriftgrößen | 6 Stufen als Variable, daneben **20 feste Größen** (10–16 px, 1,1–2,2 rem). |
| Rundungen | 3 Stufen, daneben **16 feste Werte** (2 bis 22 px, 99 px, 999 px, 50 %). |
| Schatten | 2 Stufen (`--shadow`, `--shadow-lift`), daneben 6 Einzelschatten. |
| Außenseiten | `aussen.css` (Portal, Meldung, Helfer-App) hat **eigene Namen** (`--brand`, `--ink`, `--r`) und eine Dunkel-Ansicht; die Zentrale nicht. |
| Kontrast | Weiße Schrift auf Markengrün `#3f8f2f` = **4,05 : 1** – zu wenig für normalen Text (WCAG AA verlangt 4,5 : 1). |
| Tippflächen | Auf „Heute“ 13 Bedienelemente unter 44 px (Textlinks 20–25 px, kleine Knöpfe 40 px). |
| Großbuchstaben | Abschnittstitel und Kartenköpfe in gesperrten Großbuchstaben – wirken laut und sind schlechter lesbar. |

## 2. Benannte Werte (Tokens)

Alle in `:root`, Abschnitt „Design-System v1“. **Neu** = vorher fest im Code, jetzt benannt.

### Farben

| Name | Wert | Verwendung |
|---|---|---|
| `--c-bg` | `#f4f5f3` | Seitenhintergrund |
| `--c-surface` | `#ffffff` | Karten, Listen, Felder |
| `--c-ink` | `#0f1411` | Haupttext, Überschriften (17 : 1 auf `--c-bg`) |
| `--c-ink-2` | `#2c2f33` | Fließtext zweite Ebene |
| `--c-muted` | `#6a6e74` | Nebeninfo, Datum (4,7 : 1 auf `--c-bg`) |
| `--c-line` / `--c-line-2` | `#e3e6e1` / `#d3d8d1` | Trennlinien / Rahmen von Feldern |
| `--c-dark` | `#141a16` | dunkle Leiste |
| `--c-accent` | `#3f8f2f` | Markengrün: Fortschritt, Punkte, aktive Navigation |
| `--c-accent-2` | `#2b6a20` | grüne Schrift auf hellem Grund (6,6 : 1), Hover |
| `--c-accent-fill` **neu** | `#357a28` | gefüllte Knöpfe mit weißer Schrift (5,3 : 1) |
| `--c-accent-soft` | `#edf5e9` | grüne Hinweisfläche |
| `--c-danger` / `-soft` **neu** | `#b42318` / `#fde8e4` | „Jetzt erledigen“, Fehler |
| `--c-warn` / `-soft` **neu** | `#c2410c` / `#fff4e5` | überfällig, „im Einsatz“ |
| `--c-info` / `-soft` **neu** | `#1d4ed8` / `#eef2ff` | neutrale Information |
| `--k-clean` … `--k-appointment` **neu** | Grün, Blau `#2563eb`, Hellgrün `#65a30d`, Himmelblau `#0ea5e9`, Grau `#64748b`, Violett `#7c3aed` | Art eines Einsatzes (Reinigung, Abfall, Außenanlage, Winter, Arbeit, Termin) – nur als Punkt/Strich, nie als Textfarbe |

### Schrift

Systemschrift `--font`. Stufen: `--fs-xs` 13 px · `--fs-s` 15 px · `--fs-m` 17 px (Grundtext) · `--fs-l` 20 px ·
`--fs-xl` 26 px · `--fs-xxl` 32 px. Gewichte: 400 Text, 550 Listeneinträge, 650 Überschriften, 700 Seitentitel.
Überschriften in normaler Schreibweise, **keine Großbuchstaben-Etiketten**.

### Abstände, Rundungen, Schatten, Tippflächen

| Gruppe | Werte |
|---|---|
| Abstände `--s-1` … `--s-7` | 4 · 8 · 12 · 16 · 24 · 32 · 48 px (Raster 4 px) |
| Rundungen | `--r-s` 10 px (Felder, kleine Flächen) · `--r-m` 16 px (Karten, Listen) · `--r-l` 20 px (große Flächen) · `--r-pill` 999 px (Zähler, Fortschritt) |
| Schatten | `--shadow` (ruhend) · `--shadow-lift` (angehoben, nur bei Hover) |
| Tippflächen | `--tap` 48 px für Knöpfe · `--tap-min` 44 px Untergrenze für jedes Bedienelement |

## 3. Bausteine

| Baustein | Klassen | Regeln |
|---|---|---|
| **Knopf** | `button`, `.btn`; Varianten `.primary` (gefüllt, `--c-accent-fill`), Standard (weiß, Rahmen), `.ghost` (ohne Rahmen), `.small` | Höhe ≥ 44 px. Beschriftung sagt, was passiert („Im Einsatz“, nicht „OK“). Je Bereich höchstens ein gefüllter Knopf. |
| **Karte** | `.card`, `.block` (Einsatz) | Weiß, Rahmen `--c-line`, Rundung `--r-m`, Schatten `--shadow`. Kein farbiger Rand als Schmuck; Farbe nur, wenn sie etwas bedeutet. |
| **Liste** | `.att-list` mit `.att` (gruppierte Liste) | Eine Karte, Einträge durch Linien getrennt, Pfeil rechts, Zeile ≥ 52 px. Statt vieler einzelner Kacheln. |
| **Einklappbare Gruppe** | `details.att-more` > `summary` | Zeile mit Titel, Zähler und Pfeil; offen hängt die Liste direkt darunter. |
| **Formularfeld** | `label` > `input`/`select`/`textarea` | Beschriftung über dem Feld, 16 px Schrift (kein Zoom am iPhone), Höhe ≥ 48 px, Rundung `--r-s`. |
| **Hinweis** | `.notice` (grün, Rolle `status`) | Ein Satz, mit Link zur nächsten Aktion. |
| **Fehler** | `.error` / `p.error.flash` (Rolle `alert`) | Sagt, was passiert ist und was zu tun ist; keine Entschuldigung, kein Fachbegriff. |
| **Leerer Zustand** | `.empty`, `.w-empty`, `.todo-empty` | Ein Satz, was fehlt, und wie man es anlegt („Neues mit „+ Notieren“ aufschreiben“). |
| **Ladezustand** | `[aria-busy="true"]`, `.is-loading` | Knopf bleibt sichtbar, wird blasser und zeigt einen kleinen Kreis; bei „weniger Bewegung“ ohne Drehen. *Vorbereitet, Einsatz je Seite in Phase 3.* |
| **Fortschritt** | `.today-sum progress` | Satz plus dünner Balken, keine Prozentzahl. |
| **Fahrplan** | `#tag .blocks` | Senkrechte Linie, ein Punkt je Einsatz in der Farbe seiner Art. Nur für echte Abfolgen (der Tag). |

## 4. Regeln für jede Seite

1. Erst der Satz, dann die Zahl: lieber „Noch 3 Aufgaben offen, 1 erledigt.“ als vier Zahlenkacheln.
2. Was sofort getan werden muss, steht oben; „Diese Woche“ und „Zur Info“ sind eingeklappt.
3. Nur der Objektname, keine Adressen mit Postleitzahl.
4. Jede Fläche zum Tippen ≥ 44 px; Textlinks bekommen eine unsichtbar größere Tippfläche.
5. Kontrast Text ≥ 4,5 : 1; grüne Schrift immer `--c-accent-2`.
6. Keine festen Farbwerte in neuen Regeln – nur Tokens.

## 4a. Dunkel (Design v2, 24.12.2026)
Die Zentrale (zentrale.css) ist dunkel; Helfer-App und Portal (aussen.css) bleiben hell, weil dort bei Tageslicht und ohne
Vorkenntnis gearbeitet wird. Die Werte stehen im letzten Abschnitt von zentrale.css; feste helle Farben im übrigen Stylesheet
wurden durch benannte Werte ersetzt.

| Name | Wert | Zweck |
|---|---|---|
| --c-bg | #101412 | Seitengrund (mit leichtem grünen/violetten Schimmer) |
| --c-surface / --c-surface-2 | #191e1b / #222924 | Karten / Felder, Hover |
| --c-ink / --c-ink-2 / --c-muted | #eef2ee / #c9d3cc / #9aa79f | Text: 14,9 / 11,0 / 6,8 : 1 auf Karte |
| --c-line / --c-line-2 | #2a322d / #3c4640 | Linien |
| --c-accent / --c-accent-text | #62bd4f / #86d673 | Grün als Schrift, Punkt, Fortschritt |
| --c-accent-fill | #357a28 | Grün gefüllt mit weißer Schrift (5,3:1) |
| --c-danger / -warn / -info (+ -soft) | #ff9182 / #f5ab64 / #9dbcff | Hinweise, je ≥ 6,8:1 auf ihrem Grund |
| --t-plum / --t-sky / --t-amber / --t-moss | Kacheln „Heute“ | Tag (weiß), Anfragen (dunkelblau), Meldungen (dunkelbraun), Vortage (weiß); je ≥ 5,9:1 |

Kein Umschalter Hell/Dunkel (Entscheidung des Inhabers, 26.12.2026).
Regeln: Kacheln nur für Zahlen, die zu einer Handlung führen, und jede Kachel ist ein Link. Höchstens vier Kacheln.
Ausdruck ist hell. Das Logo bleibt auf weißem Grund.

## 4b. Bewegung (Design v2, 29.12.2026)
Jede Bewegung bestätigt etwas, das man gerade getan hat. Keine Bewegung als Schmuck, keine beim Seitenstart. Bewegt werden nur
`transform` und `opacity`, nie länger als 300 ms, und nichts fängt das nächste Tippen ab. Werte im letzten Abschnitt von
`zentrale.css` („Bewegung“), Verhalten in `zentrale.js` (`tick`, `rollText`, `toast`, `send`, `setState` und der Block „Bewegung 4–6“).

| Name | Wert | Wofür |
|---|---|---|
| `--m-out` | 140 ms | Hinweis unten geht weg |
| `--m-swap` | 180 ms | weicher Wechsel von Text (Knopftext, Satz auf der Kachel, Platzhalter erscheinen) |
| `--m-in` | 220 ms | Hinweis unten kommt herein |
| `--m-check` | 250 ms | Abhaken: Kreis füllt sich, Haken zeichnet sich von links nach rechts; rückgängig umgekehrt |
| `--m-shake` | 280 ms | Fehler im Formular: Feld wackelt einmal, letzter Ausschlag kleiner (−6, +5, −3, +1 px) |
| `--m-roll` / `--m-roll-step` | 240 ms / 30 ms | Ziffern rollen um, jede weitere Ziffer 30 ms später (zusammen höchstens 300 ms) |
| `--m-fade` | 300 ms | erledigte Karte wird blasser (Deckkraft 0,8, Text bleibt ≥ 4,5 : 1) |
| `--m-wait` | 200 ms | Wartezeit, ab der Platzhalter (graue Zeilen) erscheinen; keine Dauer einer Bewegung |
| `--ease-out` | `cubic-bezier(.2,.8,.2,1)` | alles, was hereinkommt oder erscheint |
| `--ease-in` | `cubic-bezier(.4,0,1,1)` | alles, was weggeht |
| `--ease-std` | `cubic-bezier(.4,0,.2,1)` | Bewegung auf der Stelle (Haken, Wackeln, Blasserwerden) |

Die sechs Bewegungen:
1. **Abhaken** (Aufgaben, Merkliste, Einkaufsliste, Mängel): grüne Scheibe wächst, eine Abdeckung über dem Haken schrumpft nach rechts weg.
   Der Zustand (`is-done`) steht sofort fest; die Bewegung läuft nur darüber. Serverfehler: Bewegung läuft rückwärts, Hinweis unten.
2. **Zahlen auf Kacheln**: nur nach eigener Aktion (Kachel „Heute“ nach Abhaken auf „Heute“). Beim Öffnen stehen sie still.
   Vorlesehilfen hören den fertigen Satz (`.sr-only`), die rollenden Ziffern sind `aria-hidden`.
3. **Hinweis unten** (`toast`, `role="status"`): 220 ms herein, 140 ms weg.
4. **Knopftext beim Absenden** (`button[data-send]`, bisher „Senden“ beim Mailen): „Wird gesendet …“ mit `aria-busy`; ein zweites
   Tippen sendet nicht erneut. „Gesendet“ steht erst da, wenn der Server es bestätigt hat: als grüner Hinweis auf der nächsten Seite
   (die Seite wechselt nach dem Senden), der dann weich erscheint.
5. **Fehler im Formular** (Pflichtfeld, Format, Länge): roter Rand, `aria-invalid="true"`, ein Satz darunter (über `aria-describedby`),
   das erste falsche Feld bekommt den Fokus und wackelt. Eigener Satz je Feld über `data-error`. Ohne JavaScript prüft der Browser wie bisher.
6. **Platzhalter beim Laden**: graue Zeilen ohne Glanz, nur bei der Suche (⌘K) und beim Abrufen/Durchsuchen der Mails, erst ab 200 ms,
   mit `aria-busy="true"`.

**Bewegung reduzieren** (iPhone: Bedienungshilfen → Bewegung): alles wechselt sofort, ohne Bewegung, mit derselben Information.
**Bewusst nicht:** 3D-Kippen, Konfetti, Glanzeffekte, Kartenstapel, Herz-Knopf, Effekte nur für den Mauszeiger, Text-Einblendung beim Seitenstart.

## 5. Offen

- `aussen.css` (Helfer-App, Portal, Meldung) auf dieselben Namen umstellen – Phase 3, Seiten 1 und 2.
- Dunkel-Ansicht der Zentrale: gibt es bisher nicht; nicht Teil von v1.
- Kopfleiste am iPhone: auf „Heute“ ist der Seitentitel ausgeblendet (die Begrüßung ersetzt ihn); für alle Seiten in Phase 3 entscheiden.

# Prüfung Objekte, Objektseite, Kunden (Design v2, 26.12.2026)

Grundlage: erfundene Testdaten (`tests/dev/screens_fixture.php`), Chromium in 390, 820, 1180 und 1440 px. Kein echtes Gerät, kein STRATO.

## Design-Kritik (vorher)
- Objektseite: Unter dem Namen stand die volle Adresse mit Postleitzahl. Das widerspricht der Regel „nur Objektname“.
- Objektseite: Großbuchstaben-Überschriften („ANSTEHEND“, „TO-DOS“) wirkten laut und passten nicht zu „Heute“.
- Objekte: Vier Knöpfe in zwei Größen über der Liste. Zwei davon sind selten gebraucht.
- Kunden: Fachtext („Empfängerstand“), Suchfeld ohne Hinweis. Hinter jeder Kontaktzeile ein loses „·“, wenn das Telefon fehlt. Rohe Zeitstempel mit „UTC“.

## Barrierefreiheit
- Kontrast: Jeder sichtbare Text liegt bei mindestens 4,5:1. Der Test prüft das auf allen vier Seiten in allen Breiten.
- Tippflächen: Alle Bedienelemente sind mindestens 44 px hoch. Textlinks in Überschriften bekommen eine unsichtbare, größere Tippfläche.
- Suche hat eine Beschriftung für Screenreader („Objekt suchen“, „Kunde suchen“). Der Pager heißt „Weitere Seiten“.
- Der gerade geöffnete Kunde ist in der Liste markiert (`aria-current`).

## Zustände
- Leer: „Noch keine Objekte.“ bzw. „Noch keine Kunden.“ mit nächstem Schritt. Leere Suche: „Kein … gefunden.“ mit Hinweis.
- Kunde ohne Objekte: „Noch kein Objekt für diesen Kunden.“ mit Link „Objekt anlegen“.
- Fehler: wie bisher über die Fehlermeldung oben (unverändert).
- Keine Berechtigung: ohne Anmeldung zurück zur Anmeldung (vom Test geprüft).
- Lädt / offline: Seiten werden vom Server fertig ausgeliefert. Es gibt keinen eigenen Ladezustand, offline gilt der Hinweis der Zentrale (unverändert).

## Ablauf (Walkthrough) „Neuen Kunden mit Objekt anlegen“
1. Objekte → „+ Neuer Kunde mit Objekt“: Das Formular öffnet sich direkt unter der Liste. Klar.
2. Name, Adresse, Kunde ausfüllen → „Objekt anlegen“. Unverändert.
3. Kunden → Kunde öffnen: Seine Objekte stehen als Liste mit Namen. Ein Tipp öffnet das Objekt.

## Nicht geändert (bewusst)
- Formulare und Speichern auf allen drei Seiten. Design-PR ohne Logik.
- Lange Objektseite: Die Reihenfolge der Bereiche bleibt. Ein Umbau in Reiter wäre ein eigener Schritt.

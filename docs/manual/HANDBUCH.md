# Filzmann Kapazitätsmeldungen

Assistentinnen melden ihre freien Kapazitäten (laufender oder kommender Monat) an
das Büro; das Büro erfasst und pflegt sie zentral. Die App ersetzt die bisherige
Excel-Erfassung.

## Für Anwenderinnen und Anwender

### Monatsübersicht (Hauptansicht)

Die Monatsübersicht zeigt standardmäßig eine Zeile pro Kalendertag; in der
Kapazitäten-Spalte stehen die Namen der Assistenzen direkt neben ihrem Badge
(`•` alle Schichten, `F` früh, `S` spät, `T` Tag, `N` Nacht, Kombinationen z. B.
`F+N`). Umschaltbar auf „Tage als Spalten“. Ein Klick auf ein Badge löscht die
Kapazität (nur eigene oder als Büro).

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Kapazität erfassen (Bedienung)

Über „+ Neue Kapazität“ öffnen Sie das Erfassungs-Overlay: einmalig oben das
Assistenz-Suchfeld (Combobox mit Vorschlägen; als Nicht-Büro nur der eigene
Datensatz, harte Grenze 20 Treffer mit „bitte Suche eingrenzen“), darunter dynamische
Zeilen mit Tag, Einschränkung (Checkboxen der Schichtarten, leer = alle Schichten) und
Notiz (max. 500 Zeichen). Massenerfassung über `POST /api/capacities/bulk`.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung und Berechtigungen

Aktivieren Sie die App. Deny by default, serverseitig geprüft: eigene Kapazitäten darf
jede Person selbst lesen/anlegen/löschen; das Büro verwaltet fremde. Die
Assistenz-Kontext-Hinweise (Einstiegsdatum, Team, DPA) kommen über den öffentlichen
V1-Event `AssistantContextQueryEvent` — fail-closed leer ohne Provider.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flz_kapazitaet:demo:seed` / `occ flz_kapazitaet:demo:cleanup`; zentral
(de-)aktivierbar über `flz_organization`.

### Querverträge zu anderen Apps

- **flz_akut** und **flz_prognose** konsumieren `CapacityQueryEvent` (V1) dieser App —
  dafür ist es ratsam, Kapazitätsmeldungen zusammen mit der Akutschichtvermittlung
  und der Prognose zu betreiben.
- **flzplaner** plant Dienste auf Basis dieser Kapazitäten; **flzurlaub** liefert
  blockierende Abwesenheiten.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

Öffentliche V1-Grenze (kanonisch: `lib/PublicApi/V1/Contract.php`):

- Provider: `CapacityQueryEvent` / `CapacityInterval` (Ist-Kapazitäten),
  `AssistantContextQueryEvent` / `AssistantContext` (Kontext-Hinweise) — Events
  fail-closed ohne Listener.
- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`.
- Demo-Content-Vertrag DC-01: `flz_kapazitaet:demo:seed` / `:demo:cleanup`.
- Regeln siehe `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.

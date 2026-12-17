# Kapazitätsmeldungen

Nextcloud-App `flz_kapazitaet`: Assistentinnen melden ihre freien Kapazitäten (laufender oder kommender Monat) an das Büro; das Büro erfasst und pflegt sie zentral. Die App ersetzt die bisherige Excel-Erfassung.

## Aktueller Stand (v1, Entwicklung)

- **Erfassung**: Massenerfassung vieler Kapazitäten für eine Assistenz über ein Overlay (Plus-Button „+ Neue Kapazität“) mit einmaligem Assistenz-Suchfeld oben und dynamischen Zeilen (Tag/Einschränkung/Notiz) darunter (`POST /api/capacities`, `POST /api/capacities/bulk`); Einzel-Erfassung ebenfalls möglich. Pro Kapazität: Tag (JJJJ-MM-TT), optionale Einschränkung (leer = alle Schichten am Tag anfragbar; sonst kanonische Komma-Liste aus `frueh`/`spaet`/`tag`/`nacht` mit ODER-Semantik, z. B. `frueh,nacht` = Nacht + Früh, in der Erfassungsmaske als Checkboxen) und kurze Notiz (max. 500 Zeichen).
- **Monatsübersicht**: Default eine Zeile je Kalendertag mit einer einzigen Kapazitäten-Spalte — der Name der Assistenz steht direkt in der Zelle neben dem Badge, sodass eine Spalte die Kapazitäten verschiedener Assistenzen halten kann (umschaltbar auf „Tage als Spalten“: eine Zeile, Tag-Spalten; persisted via localStorage); Instanz-Zeitzone. Badges: `•` alle Schichten, `F` früh, `S` spät, `T` Tag, `N` Nacht, Kombinationen z. B. `F+N`. Klick auf ein Badge löscht die Kapazität (nur eigene oder als Büro). **Erfassung** über Plus-Button („+ Neue Kapazität“) oberhalb der Tabelle in einem Overlay (`<dialog>`).
- **Liste**: alle sichtbaren Kapazitäten sortiert nach Tag mit Löschmöglichkeit.
- **Assistenz-Suchfeld**: Einmalig oben in der Erfassungsmaske (Overlay) ist das Assistenz-Feld eine Combobox (`role="combobox"`) mit aufklappender Vorschlagliste (`role="listbox"`) — Suche per Freitext nach UID oder Anzeigename (`GET /api/users?q=`, Debounce 250 ms), Auswahl per Klick oder Tastatur (Arrow/Enter/Escape), übernommene UID landet im Feld. Deny by default: nur Büros erhalten Treffer für fremde Nutzer, alle anderen nur den eigenen Datensatz; hartes Limit 20, bei weiteren Treffern erscheint `truncated` und ein nicht wählbarer Hinweis „… bitte Suche eingrenzen“.
- **Kontext-Hinweise**: Die Antwort von `GET /api/users` enthält `hints` (uid → `entryDate`/`dpa`/`team`) über den öffentlichen V1-Event `AssistantContextQueryEvent` (fail-closed leer ohne Provider). Die Vorschlagliste zeigt Badges („neu seit …“, „Team …“, „DPA“) und sortiert Neu-Einsteiger (neuestes Einstiegsdatum) vorn, dann Personen mit Team im Büro, dann alphabetisch.
- **Menü**: Die App gehört zur Org-Suite (FLZ-Bereich), nicht zu BR. Standalone (OrgSuite inaktiv) registriert der `StandaloneNavigationListener` den Eintrag „Kapazität“ (id/app `flz_kapazitaet`, Order 87, Route `flz_kapazitaet.page.index`); mit aktiver OrgSuite erscheint die App im FLZ-Suite-Bereich über die app-lokale ProductFamily-V1-Deklaration (`ProductFamilyCapability`, von orgsuite ausgelesen) bzw. entscheidet der öffentliche `SuiteMenuCapability`-Vertrag (verbindliche Fallback-Regel Simon 2026-12-01: eigener Eintrag auch bei `menu_enabled === false` oder wenn `flz_kapazitaet` in `menu_apps.flz` fehlt). Die Consumer-Regel liegt zentral im Kategorie-A-Modul `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`vendor/flz-shared`, `SuiteMenuReader` auf der öffentlichen `OCP\Capabilities\ICapabilitiesManager`-API; private Nextcloud-APIs werden nicht verwendet). Kein LocalBase (neue Apps; Umstellung auf flz_shared/flz_organization), keine statische `<navigations>`-Deklaration. Navigation erteilt keine Rechte, die Berechtigung wird serverseitig geprüft.
- **Berechtigung (deny by default, serverseitig geprüft)**: eigene Kapazitäten darf jede Person selbst lesen/anlegen/löschen. Mitglieder der nativen Nextcloud-Gruppen aus der AppConfig `office_groups` (Admin-Einstellungen, kommagetrennt; **Default: `Buero,EB`** (Rollen „office“/„eb“ der Organisationsdefinition), explizites Leeren schaltet Büro-Rechte ab) sehen und bearbeiten alle Kapazitäten. Unbekannte Assistenz-UIDs werden abgelehnt.
- **Cross-App-Vertrag**: `OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent` (V1, read-only) liefert Kapazitäten für angefragte Assistenz-UIDs und einen Zeitraum an Konsumenten wie flz_akut. Abgleichregel (`CapacityMatching`): Ein Tag umfasst 00:00–24:00 Uhr in der Instanz-Zeitzone; eine Schicht zählt, wenn sie den Tag überlappt. `nacht` = mehr als die Hälfte der Schichtdauer liegt zwischen 00:00 und 06:00 Uhr; `tag` = nicht nacht; `frueh` = Schichtbeginn vor 12:00 Uhr; `spaet` = Beginn ab 12:00 Uhr.
- **Retention**: Automatische Löschung X Tage nach Ablauf des Kapazitätstags (Default 30, konfigurierbar 1–365) — nur durch die native Gruppe „Datenschutzbeauftragte“ änderbar (`PUT /api/admin/retention`, AppConfig `retention_days`), täglicher Background-Job `RetentionJob`, RetentionProvider V1 gegen flz_data_protection.
- **Rechteinventar**: `KapazitaetPermissionProvider` meldet die bestehenden Eigentums-, Büro-, Retention- und technischen Adminrechte über den öffentlichen Berechtigungsmatrix-V1-Vertrag; ohne Bürogruppen werden keine Fremdzugriffsrechte gemeldet. Native Administration erteilt keinen fachlichen Vollzugriff.
- **Datenschutz**: Art.-15-Ausgaben unterscheiden eigene Kapazitäten und eigene Erfassungsreferenzen. Fremde Kennungen und fremde Kapazitätsangaben fehlen; ungeprüfte Notizinhalte werden mit sichtbarem `partial`-Status zurückgehalten. PersonalDataProvider, ProcessingMetadataProvider und RetentionProvider gegen den öffentlichen flz_data_protection-V1-Vertrag; Processing-Katalog in `resources/privacy-processing.json`. Rechtsgrundlage: Einwilligung (Art. 6 Abs. 1 lit. a DSGVO) — die freiwillige Meldung selbst ist die Einwilligung, jederzeit widerrufbar; Backup/Restore bleiben als `PRIVACY-DECISION-REQUIRED` ausgewiesen. Zeitzone ist die Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen.

## Installation und Betrieb

- App im `custom_apps`-Verzeichnis ablegen und in Nextcloud aktivieren (`occ app:enable flz_kapazitaet`); Migration legt die Tabelle `flz_kapazitaet_cap` an.
- Deklarierter Support: Nextcloud 33–35. Lizenz: AGPL (siehe `LICENSE`).
- **Admin-Einstellungen** (Einstellungen → Kapazitätsmeldungen): Büro-Gruppen (`office_groups`, kommagetrennte native Gruppen-IDs, nur Nextcloud-Admins, `PUT /api/admin/office-groups`) und Aufbewahrungsfrist (`retention_days`, nur Gruppe „Datenschutzbeauftragte“, `PUT /api/admin/retention`).

## Tests

- PHP: `php tests/run.php` (Domain-, Workflow-, Provider- und Vertragstests mit InMemory-Store).
- JavaScript: `node tests/run-js.mjs` (Syntax-/Smoke- und Runtime-Verhaltenstests gegen gemockte DOM-/fetch-Umgebung).
- DDEV-Browser-Smoke (opt-in, vor Push): `bash tests/browser-ddev-smoke.sh` — prüft gegen die laufende DDEV-Instanz Login, Menü-Verankerung (direkter Eintrag ohne OrgSuite bzw. FLZ-Suite-Bereich mit OrgSuite) und dass die App-Seite rendert. Voraussetzungen: DDEV läuft, `occ app:enable flz_kapazitaet`, google-chrome auf dem Host.

## Dokumentationsindex

- `ROADMAP.md`: offene Arbeit und Entscheidungen.
- `CHANGELOG.md`: abgeschlossene Änderungen.
- `docs/architecture.md`: fachliche und technische Architektur, Daten- und Integrationsgrenzen.
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- `docs/manual-acceptance.md`: manuelle Prüfvorschrift.
- `docs/manual/HANDBUCH.md`: Handbuch für Anwenderinnen/Anwender und Administratorinnen/Administratoren (PDF beim Release).
- `resources/privacy-processing.json`: kanonischer Processing-Katalog (technischer Vertrag).

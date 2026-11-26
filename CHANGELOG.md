# Changelog

## Unreleased

- CSV-Export `GET /api/export.csv` (sichtbare Kapazitäten, Semikolon-CSV mit RFC4180-Quoting) und Komfortsuche `GET /api/users?q=` für die Erfassungsmaske (nur Büro sieht fremde Nutzer, Limit 20).

- Erstversion: Erfassung einzelner und vieler Kapazitäten (Assistenz, Tag, Einschränkung früh/spät/Tag/Nacht/alle, Notiz), Monatsmatrix, Liste mit Löschung, serverseitige Berechtigung (eigene Kapazitäten / Büro-Gruppen via `office_groups`), öffentlicher read-only V1-Eventvertrag `CapacityQueryEvent` für flz_akut, PersonalData-/ProcessingMetadata-Provider mit Processing-Katalog, Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen.

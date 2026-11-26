# Changelog

## Unreleased

- Monatsübersicht und -navigation in der grundsätzlichen Darstellung von flzcalendar: Navigationsleiste (Vorheriger/Nächster Monat, Monats-Label als output, Monat-Picker), Tag-Spalten mit Wochentag+Datum und Titel, Wochenende markiert, sticky Kopfzeile und sticky Assistenz-Spalte, Scroll-Wrap (flz-kap-calendar/flz-kap-table-wrap).

- Standard-Layout wie alle FLZ-Apps: `orgsuite-host`-Quermenü im Template und deckender App-Hintergrund (`background: var(--color-main-background)`, volle Breite) — Text bleibt über dem blauen Theming-Hintergrund lesbar.
- Fix: `IConfig::getValueString()` existiert in NC 34 nicht — Zeitzone über `getSystemValueString('timezone', 'UTC')` (CapacityController, RetentionService); 503-Fehler im `/api/state` dadurch behoben.
- 503-Catch-all loggt die Exception jetzt strukturiert (Psr\Log\LoggerInterface) statt sie still zu schlucken (CapacityController, AdminSettingsController).
- Browser-Smoke assertet Quermenü-Eintrag, deckenden Hintergrund und erfolgreichen API-Status.
- DDEV-Browser-Smoke `tests/browser-ddev-smoke.sh` + `tests/js/browser-ddev-smoke.mjs`: Login, Menü-Verankerung (Standalone-Eintrag bzw. FLZ-Suite-Bereich unter OrgSuite) und rendernde App-Seite gegen laufendes DDEV (google-chrome via CDP).
- Menü-Verankerung zur Org-Suite (FLZ, nicht BR): OCP-only `StandaloneNavigationListener` (kein LocalBase — Umstellung auf flz_shared/flz_organization) für den Standalone-Eintrag „Kapazität“ (Order 87), plus explizites FLZ-Ziel in orgsuite `SuiteTargetCatalog::FLZ_EXTRA_TARGETS`; statische `<navigations>` aus `info.xml` entfernt.
- Default-Büro-Gruppen: ohne gespeicherte Konfiguration gilt `office_groups = Büromitarbeiterinnen,Einsatzbegleitungen` (`AccessService::DEFAULT_OFFICE_GROUPS`); explizites Leeren in den Admin-Einstellungen schaltet Büro-Rechte ab.

- Admin-Einstellungen (Settings-Section „Kapazitätsmeldungen“): Büro-Gruppen und Retention-Frist per UI pflegen (`GET /api/admin/settings`, `PUT /api/admin/office-groups` nur NC-Admin, `PUT /api/admin/retention` nur DSB); `AccessService::saveOfficeGroups` validiert Gruppen gegen `IGroupManager` und normalisiert.

- Retention umgesetzt (Entscheidung Simon): Kapazitätstag + konfigurierte Frist (Default 30 Tage, 1–365 konfigurierbar) — `PUT /api/admin/retention` nur für native Gruppe „Datenschutzbeauftragte“, täglicher `RetentionJob`, `RetentionProvider` V1 (`capacity_report_retention`, REVIEW). Rechtsgrundlage im Processing-Katalog jetzt Einwilligung (Art. 6 Abs. 1 lit. a DSGVO, freiwillige Meldung, widerrufbar) statt PRIVACY-DECISION-REQUIRED. Entscheidung: alle Büros sehen alle Kapazitäten (flache native Gruppen `office_groups` bleiben, kein flz_organization-Scoping).

- CSV-Export `GET /api/export.csv` (sichtbare Kapazitäten, Semikolon-CSV mit RFC4180-Quoting) und Komfortsuche `GET /api/users?q=` für die Erfassungsmaske (nur Büro sieht fremde Nutzer, Limit 20).

- Erstversion: Erfassung einzelner und vieler Kapazitäten (Assistenz, Tag, Einschränkung früh/spät/Tag/Nacht/alle, Notiz), Monatsmatrix, Liste mit Löschung, serverseitige Berechtigung (eigene Kapazitäten / Büro-Gruppen via `office_groups`), öffentlicher read-only V1-Eventvertrag `CapacityQueryEvent` für flz_akut, PersonalData-/ProcessingMetadata-Provider mit Processing-Katalog, Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen.

# Changelog

## Unreleased

- CSV-Export auf Wunsch entfernt (Route, UI, Formatter und Export-Test).
- Privacy-Projektion trennt eigene Kapazitäten von Erfassungsreferenzen; fremde Kennungen und Kapazitätsangaben fehlen, ungeprüfte eigene Notizinhalte bleiben sichtbar partial.
- PermissionProvider bildet bestehende Fach- und Einstellungsrechte aus den aktuellen Gruppenquellen ab; Attributvertrag prüft aufgelöste PHP-Attribute.
- Doppelte manuelle Fall-IDs eindeutig gemacht (Prüfvorschrift 1.1).

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.
- Assistenz-Suchfeld: Die automatische Vorgabe (eigene UID ohne Büro-Recht) verschwindet beim Klick/Fokus ins Suchfeld, damit die Freitextsuche nutzbar ist; eine bewusst per Klick/Enter übernommene oder eingetippte UID wird durch Klick nicht geleert (`uidPreset` in `js/app.js`).

- Keine Dubletten mehr: `(assistant_uid, day, restriction)` ist fachlicher Schlüssel; `CapacityWorkflow::create` lehnt eine exakt gleiche Kombination (nach Normalisierung der Einschränkung, unabhängig von der Notiz) per `findExisting` mit 400 ab — auch innerhalb eines Bulk-Aufrufs. Gleicher Tag mit anderer Einschränkung bleibt zulässig. DB-Backstop gegen Race-Conditions: Migration `Version000003Date202611260001` legt UNIQUE-Index `flz_kap_as_day_restr_uq` auf `(assistant_uid, day, restriction)`; ein trotzdem kollidierender Insert wird in `DbCapacityStore` als derselben 400-Fehler geworfen. App-Version 0.1.0-dev.3.
- Truncation-Hinweis in der AS-Vorschlagliste: `UserSearchService` holt LIMIT+1 und liefert `truncated` in `GET /api/users`; bei `truncated=true` erscheint ein nicht wählbarer Eintrag „… weitere Treffer — bitte Suche eingrenzen“.
- Kontext-Hinweise (Effektivität) in der Vorschlagliste: neuer öffentlicher V1-Vertrag `AssistantContextQueryEvent` + `AssistantContext` (`entryDate`/`dpa`/`team`), konsumiert fail-closed über `AssistantContextService` in `GET /api/users` (`hints`-Map); UI zeigt Badges („neu seit …“, „Team …“, „DPA“) und sortiert Neu-Einsteiger vorn, dann Team im Büro. Provider (z. B. flzrecruitment plannedStartDate, Team aus der Organisation, geplantes DPA-Modul) sind eigene Folgeaufgaben.
- Erfassungs-Overlay umgebaut: Assistenz wird einmalig oben über das Suchfeld gewählt (`flz-kap-bulk-uid`), darunter nur noch Zeilen mit Tag/Einschränkung/Notiz + „+ Zeile hinzufügen“; alle Zeilen bekommen dieselbe UID, ohne Assistenz wird nichts gesendet (Status-Hinweis).
- Assistenz-Feld im Erfassungs-Overlay ist ein echtes Suchfeld: Combobox (`role="combobox"`, `aria-expanded`/`aria-controls`) mit eigener Vorschlagliste (`flz-kap-suggestions`, `role="listbox"`/`role="option"`) je Zeile statt Datalist; Auswahl per Klick oder Arrow/Enter/Escape; `GET /api/users?q=` bleibt serverseitig gefiltert (Debounce 250 ms).
- Monatsmatrix: Name der Assistenz steht direkt in der Zelle (`flz-kap-entry` mit `flz-kap-entry-name` + Badge) — eine Kapazitäten-Spalte genügt für alle Assistenzen; Toggle „Tage als Zeilen“ (Default) / „Tage als Spalten“ (eine Zeile „Alle Assistenzen“).
- Erfassung in Overlay: Plus-Button „+ Neue Kapazität“ (`flz-kap-open-bulk`) oberhalb der Monatsmatrix öffnet `<dialog id="flz-kap-bulk-dialog">` per showModal(); schließt per Schließen-Button, Backdrop-Klick oder nach erfolgreichem Speichern.
- Kombinierte Einschränkungen: Einschränkung ist kanonische Komma-Liste (z. B. `frueh,nacht` = Nacht + Früh, `spaet,nacht` = Spät + Nacht) mit ODER-Semantik beim Abgleich (`CapacityMatching::normalizeRestriction`/`restrictionMatches`, V1-Vertrag `CapacityInterval` ebenso); Erfassungsmaske mit Checkboxen statt Select (keine Auswahl = alle Schichten); Badges z. B. `F+N`, Label „Früh + Nacht“. Migration `Version000002Date202611270001` verbreitert `restriction` auf varchar(32); App-Version 0.1.0-dev.2.
- Fix: `DbCapacityStore::insert()` bindet `created_at`/`updated_at` als PARAM_DATE_IMMUTABLE und normalisiert die Rückgabe — Create/Bulk-POST lieferte zuvor DateTimeImmutable in der Response (503).
- flz_akut-Verbraucher: `restrictionMatches`/`capacityBadge` in `js/app.js` werten Komma-Listen mit ODER aus (Badge z. B. `F+N`).
- Monatsübersicht und -navigation in der grundsätzlichen Darstellung von flzcalendar: Navigationsleiste (Vorheriger/Nächster Monat, Monats-Label als output, Monat-Picker), Default **Tage als Zeilen** (eine Zeile pro Tag mit Wochentag+Datum und Titel, umschaltbar auf Assistenzen als Zeilen/Tag-Spalten via `flz-kap-toggle-view`), Wochenende markiert, sticky Kopfzeile und sticky erste Spalte, Scroll-Wrap (flz-kap-calendar/flz-kap-table-wrap).

- Standard-Layout wie alle FLZ-Apps: `orgsuite-host`-Quermenü im Template und deckender App-Hintergrund (`background: var(--color-main-background)`, volle Breite) — Text bleibt über dem blauen Theming-Hintergrund lesbar.
- Fix: `IConfig::getValueString()` existiert in NC 34 nicht — Zeitzone über `getSystemValueString('timezone', 'UTC')` (CapacityController, RetentionService); 503-Fehler im `/api/state` dadurch behoben.
- 503-Catch-all loggt die Exception jetzt strukturiert (Psr\Log\LoggerInterface) statt sie still zu schlucken (CapacityController, AdminSettingsController).
- Browser-Smoke assertet Quermenü-Eintrag, deckenden Hintergrund und erfolgreichen API-Status.
- DDEV-Browser-Smoke `tests/browser-ddev-smoke.sh` + `tests/js/browser-ddev-smoke.mjs`: Login, Menü-Verankerung (Standalone-Eintrag bzw. FLZ-Suite-Bereich unter OrgSuite) und rendernde App-Seite gegen laufendes DDEV (google-chrome via CDP).
- Menü-Verankerung zur Org-Suite (FLZ, nicht BR): OCP-only `StandaloneNavigationListener` (kein LocalBase — Umstellung auf flz_shared/flz_organization) für den Standalone-Eintrag „Kapazität“ (Order 87), plus explizites FLZ-Ziel in orgsuite `SuiteTargetCatalog::FLZ_EXTRA_TARGETS`; statische `<navigations>` aus `info.xml` entfernt.
- Default-Büro-Gruppen: ohne gespeicherte Konfiguration gilt `office_groups = Buero,EB` (`AccessService::DEFAULT_OFFICE_GROUPS`) — orientiert an den Rollen „office“ (Gruppe `Buero`) und „eb“ (Gruppe `EB`) der flz_organization-Organisationsdefinition; explizites Leeren in den Admin-Einstellungen schaltet Büro-Rechte ab.

- Admin-Einstellungen (Settings-Section „Kapazitätsmeldungen“): Büro-Gruppen und Retention-Frist per UI pflegen (`GET /api/admin/settings`, `PUT /api/admin/office-groups` nur NC-Admin, `PUT /api/admin/retention` nur DSB); `AccessService::saveOfficeGroups` validiert Gruppen gegen `IGroupManager` und normalisiert.

- Retention umgesetzt (Entscheidung Simon): Kapazitätstag + konfigurierte Frist (Default 30 Tage, 1–365 konfigurierbar) — `PUT /api/admin/retention` nur für native Gruppe „Datenschutzbeauftragte“, täglicher `RetentionJob`, `RetentionProvider` V1 (`capacity_report_retention`, REVIEW). Rechtsgrundlage im Processing-Katalog jetzt Einwilligung (Art. 6 Abs. 1 lit. a DSGVO, freiwillige Meldung, widerrufbar) statt PRIVACY-DECISION-REQUIRED. Entscheidung: alle Büros sehen alle Kapazitäten (flache native Gruppen `office_groups` bleiben, kein flz_organization-Scoping).

- CSV-Export `GET /api/export.csv` (sichtbare Kapazitäten, Semikolon-CSV mit RFC4180-Quoting) und Komfortsuche `GET /api/users?q=` für die Erfassungsmaske (nur Büro sieht fremde Nutzer, Limit 20).

- Erstversion: Erfassung einzelner und vieler Kapazitäten (Assistenz, Tag, Einschränkung früh/spät/Tag/Nacht/alle, Notiz), Monatsmatrix, Liste mit Löschung, serverseitige Berechtigung (eigene Kapazitäten / Büro-Gruppen via `office_groups`), öffentlicher read-only V1-Eventvertrag `CapacityQueryEvent` für flz_akut, PersonalData-/ProcessingMetadata-Provider mit Processing-Katalog, Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen.

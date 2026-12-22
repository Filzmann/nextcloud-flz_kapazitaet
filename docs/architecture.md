# Architektur – Kapazitätsmeldungen (flz_kapazitaet)

## Zweck und Einordnung

Die App erfasst Kapazitätsmeldungen von Assistentinnen an das Büro: an welchen Tagen im laufenden oder kommenden Monat sie noch arbeiten könnten, optional eingeschränkt auf früh/spät/Tag/Nacht. Kategorie A gemäß ADR 0001: eigenständige Laufzeit-App **ohne** gemeinsame Bibliothek (kein LocalBase). Es gibt keine schreibende Abhängigkeit zu anderen Fach-Apps.

## Datenmodell

Tabelle `flz_kapazitaet_cap` (Migrationen `Version000001Date202611260001`, `Version000002Date202611270001`, `Version000003Date202611260001` mit UNIQUE-Index `flz_kap_as_day_restr_uq` auf `(assistant_uid, day, restriction)`):

| Spalte | Bedeutung |
| --- | --- |
| `id` | Primärschlüssel |
| `assistant_uid` | Nextcloud-UID der Assistenz (Index zusammen mit `day`) |
| `day` | Kalendertag (DATE) in der Instanz-Zeitzone |
| `restriction` | `''` (alle Schichten) oder kanonische Komma-Liste aus `frueh`, `spaet`, `tag`, `nacht` (varchar(32), ODER-Semantik, z. B. `frueh,nacht`) |
| `note` | optionale kurze Notiz (max. 500 Zeichen, NULL wenn leer) |
| `created_by` / `created_at` / `updated_at` | Erfassungs-Audit |

**Dubletten-Schlüssel**: `(assistant_uid, day, restriction)` ist der fachliche Schlüssel einer Kapazität. `CapacityWorkflow::create` prüft vor dem Einfügen per `CapacityStore::findExisting` (Tag als `Y-m-d`, Einschränkung nach kanonischer Normalisierung), ob die exakt gleiche Kombination bereits existiert, und lehnt sonst mit `InvalidArgumentException` (HTTP 400) ab — die Notiz ist nicht Teil des Schlüssels. Gleicher Tag mit anderer Einschränkung, anderer Tag oder andere Assistenz sind keine Dubletten. Bulk läuft über denselben Einzel-Create, eine interne Dublette in einer Liste wird nach dem ersten Eintrag abgelehnt. DB-seitig erzwingt der UNIQUE-Index `flz_kap_as_day_restr_uq` dieselbe Eindeutigkeit als Race-Backstop; eine verletzte Unique-Constraint wird in `DbCapacityStore::insert` in denselben fachlichen 400-Fehler übersetzt. Es gibt keine eigenen Sessions, Tokens oder Caches. Die Instanz-Zeitzone kommt aus den Nextcloud-Systemeinstellungen (`IConfig` system `timezone`) — Single Source of Truth, keine eigene Zeitzonen-Einstellung.

## Berechtigung (deny by default, serverseitig)

`AccessService` prüft vor jedem Zugriff:

- Lesen: eigene Kapazitäten (`listForUids([currentUid])`) oder, bei Mitgliedschaft in einer der nativen Gruppen aus AppConfig `office_groups`, alle (`listAll`). Default der AppConfig: `Buero,EB` (`AccessService::DEFAULT_OFFICE_GROUPS`, orientiert an den Rollen „office“/„eb“ der flz_organization-Organisationsdefinition); ein explizit gespeicherter Leerwert deaktiviert Büro-Rechte.
- **Monatsübersicht**: Grundsätzliche Darstellung wie flzcalendar (Navigationsleiste mit Monats-Label/Picker, sticky Kopfzeile und erste Spalte, Wochenende hervorgehoben); Default „Tage als Zeilen“ mit einer Kapazitäten-Spalte, in deren Zellen der Assistenz-Name direkt neben dem Badge steht (`flz-kap-entry`), umschaltbar auf „Tage als Spalten“ (eine Zeile, Tag-Spalten); eigene Klassen mit `flz-kap-`-Präfix, kein Asset-Zugriff auf flzcalendar. Erfassung läuft in einem `<dialog>`-Overlay hinter dem Plus-Button `flz-kap-open-bulk` oberhalb der Tabelle (showModal/close, Backdrop-Klick schließt, Speichern schließt mit); das Assistenz-Feld ist einmalig oben im Formular eine Combobox mit einer Vorschlagliste (`flz-kap-bulk-uid` + `flz-kap-bulk-suggestions`, `GET /api/users?q=` debounced, serverseitig auf Büro bzw. eigene UID gefiltert, hartes Limit 20 mit `truncated`-Flag bei weiteren Treffern) und gilt für alle Zeilen darunter (Tag/Einschränkung/Notiz). Ohne Büro-Recht wird die eigene UID als Vorgabe ins Feld eingetragen; diese Vorgabe verschwindet beim Klick/Fokus ins Suchfeld, eine bewusst gewählte UID bleibt erhalten. Kontext-Hinweise kommen über den öffentlichen V1-Event `AssistantContextQueryEvent` (`AssistantContext`: entryDate/dpa/team) fail-closed in `hints` der Antwort; die Liste sortiert Neu-Einsteiger vorn, dann Team im Büro. DPA-Fallkapazitäten (Merkmal „D“) werden fail-closed über den öffentlichen flz_dpa-V1-Vertrag `dpa-case-capacity` (`DpaCapacityService`) gelesen, auf die eigene UID gefiltert und in `GET /api/state` als Abschnitt `dpa` hervorgehoben; ohne flz_dpa bleibt der Abschnitt leer (Standalone).
- **Layout**: App-Template enthält wie alle FLZ-Apps den `orgsuite-host` (Quermenü); das App-Root nutzt volle Breite mit `background: var(--color-main-background)` und `color: var(--color-main-text)`, damit Inhalt über dem instanzseitigen Theming-Hintergrund lesbar bleibt.
- **Navigation**: Die App ist Org-Suite-FLZ-Ziel (nicht BR). `lib/Listener/StandaloneNavigationListener.php` ist eine dünne Subklasse des Kategorie-A-Moduls `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`OCA\FlzKapazitaet\Vendor\Filzmann\Shared\SuiteNavigation`, LoadAdditionalEntriesEvent). Standalone (OrgSuite inaktiv) trägt sie den Menüeintrag ein (id/app `flz_kapazitaet`, Order 87, Label „Kapazität“, Route `flz_kapazitaet.page.index`); mit aktiver OrgSuite erscheint die App im FLZ-Suite-Bereich über die app-lokale ProductFamily-V1-Deklaration (`lib/ProductFamily/ProductFamily.php` + `ProductFamilyCapability`, von orgsuite über `ProductFamilyReader` ausgelesen) bzw. entscheidet der öffentliche `SuiteMenuCapability`-Vertrag (Fallback-Regel Simon 2026-12-01: eigener Eintrag auch bei `menu_enabled === false` oder fehlender eigener App-ID in `menu_apps.flz`). Gelesen wird die Capability ausschließlich über den Vendor-`SuiteMenuReader` von der öffentlichen OCP-Capabilities-API (`OCP\Capabilities\ICapabilitiesManager`); private Nextcloud-APIs (`\OC\CapabilitiesManager`, `Server::get`) werden nicht verwendet, die korrekte NC-Schnittstelle ist `OCP\INavigationManager` (`TYPE_APPS === 'link'`). Bewusst kein LocalBase (neue Apps dürfen LocalBase nicht nutzen — Umstellung auf flz_shared/flz_organization); keine statische `<navigations>`-Deklaration in `info.xml`. Navigation erteilt keine Rechte.
- Schreiben (anlegen/löschen): eigene UID oder Büro-Gruppe (`assertCanWrite`). Löschen fremder Kapazitäten ohne Büro-Recht ist `403`. Unbekannte Assistenz-UIDs werden beim Anlegen abgelehnt (`IUserManager::userExists`).
- Alle Endpunkte sind `NoAdminRequired`; schreibende Endpunkte (POST/DELETE) haben **kein** `NoCSRFRequired` und bleiben damit CSRF-geschützt. GET-Endpunkte sind `NoCSRFRequired`.
- **Admin-Einstellungen**: Settings-Section mit `GET /api/admin/settings`, `PUT /api/admin/office-groups` (nur native `admin`-Gruppe, serverseitig geprüft; Gruppen-IDs werden gegen `IGroupManager::groupExists` validiert und normalisiert) und `PUT /api/admin/retention` (nur DSB-Gruppe). Schreibende Admin-Routen bleiben CSRF-geschützt.
- **Nutzersuche**: `GET /api/users?q=` (GET, `NoAdminRequired`/`NoCSRFRequired`) liefert höchstens 20 Treffer nach UID/Anzeigename. Deny by default: ohne Büro-Gruppe nur der eigene Datensatz (`UserSearchService`).

## Schichten und Abgleichregel

`CapacityMatching` definiert den fachlichen Abgleich (identisch in PHP und im JS-Konsumenten):

- Ein Kapazitätstag umfasst den Kalendertag 00:00 bis Folgetag 00:00 Uhr in der Instanz-Zeitzone. Eine Schicht zählt, wenn sie diesen Zeitraum überlappt (auch über Mitternacht).
- `nacht`: mehr als die Hälfte der Schichtdauer liegt zwischen 00:00 und 06:00 Uhr (dieselbe Regel wie die Tag/Nacht-Anzeige in flz_akut).
- `tag`: nicht nacht. `frueh`: Schichtbeginn vor 12:00 Uhr Instanz-Zeit. `spaet`: Beginn ab 12:00 Uhr.
- `''` (leer): alle Schichten des Tages.

## Cross-App-Vertrag (öffentlich, versioniert, read-only)

`OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent` (V1) wird vom `CapacityQueryListener` beantwortet: Er erhält Start/Ende (UTC) und eine Liste von Assistenz-UIDs, liefert `CapacityInterval`-Einträge nur für angefragte UIDs, deren Tag das Fenster überlappt. Konsumenten (z. B. flz_akut) dispatchen den Event fail-closed per `class_exists` und behandeln ein fehlendes/fehlerhaftes Provider-Ergebnis als leere Liste (gültiger Standalone-Zustand, keine Rechte). Die App liest oder schreibt niemals Tabellen, Klassen oder AppConfig anderer Apps; der Vertrag liegt vollständig in dieser App.

## Controller-Schichten

Controller bleiben dünn (`PageController`, `CapacityController` mit `respond`-Wrapper: 400 bei `InvalidArgumentException`, 403 bei `DomainException`, 503 sonst). Fachlogik liegt in `CapacityWorkflow` (Validierung: Tag als `Y-m-d`, Einschränkung als Komma-Kombination aus fester Liste (`CapacityMatching::normalizeRestriction`), Notiz max. 500 Zeichen), Datenzugriff in `CapacityStore`/`DbCapacityStore` (QueryBuilder, gebundene Parameter).

## Datenschutz

- Personenbezogene Verarbeitung `capacity_reports` mit Katalog in `resources/privacy-processing.json` (Schema `docs/contracts/privacy-processing-metadata.schema.json` im Parent). Rechtsgrundlage: Einwilligung (Art. 6 Abs. 1 lit. a DSGVO) — die freiwillige Meldung der Assistenz ist die Einwilligung, jederzeit widerrufbar (Löschung auf Antrag). Backup/Restore bleibt als `PRIVACY-DECISION-REQUIRED` ausgewiesen.
- Retention: `RetentionService` löscht eine Kapazität, sobald ihr Kalendertag (Instanz-Zeitzone) plus die konfigurierte Frist in der Vergangenheit liegt (Default 180 Tage, vereinheitlicht 2026-12-19; Range 1–365). Konfiguration ausschließlich über `PUT /api/admin/retention` durch die native Gruppe „Datenschutzbeauftragte“ (serverseitig geprüft, CSRF-geschützt); Ausführung durch den täglichen `RetentionJob`. `KapazitaetRetentionProvider` (RetentionProvider V1) meldet Policy `capacity_report_retention` und abgelaufene Kandidaten als REVIEW an flz_data_protection.
- `KapazitaetPersonalDataProvider` (PersonalDataProvider V1 gegen flz_data_protection) projiziert eigene Kapazitäten und eigene Erfassungsreferenzen als Art.-15-Auskunft. Erfassungsreferenzen fremder Kapazitäten enthalten weder fremde Kennungen noch deren Tag, Einschränkung oder Notiz. Fremde Erstellerkennungen fehlen auch bei eigenen Kapazitäten. Ungeprüfte Freitextnotizen werden zurückgehalten und als `partial` mit Prüfhinweis ausgewiesen; `KapazitaetProcessingMetadataProvider` liefert den Katalog. Registrierung über `KapazitaetProviderListener`.
- Notizen sind Freitext mit Zweckbindung; keine Telefonnummern, Diagnosen oder Kommunikationsinhalte. Logs enthalten keine Notiz-Inhalte.

`KapazitaetPermissionProvider` bildet die genannten Rechte über den öffentlichen Berechtigungsmatrix-V1-Vertrag ab; Bürogruppen stammen aus `AccessService`, die DSB-Gruppe aus `RetentionSettingsService`. Eine leere Bürogruppenkonfiguration erzeugt keine Fremdzugriffsregeln. Native Administration hat ausschließlich technische Einstellungsrechte und erhält keinen fachlichen Vollzugriff; ADR 0004 ist insoweit nicht anwendbar.

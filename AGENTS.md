# AGENTS.md – Kapazitätsmeldungen

## Projekt und Grenze

Dieses eigenständige Git-Repository enthält die Nextcloud-App `flz_kapazitaet`.
Diese Datei und die beiden lokal mitgeführten Skills bilden die vollständige Repository-Steuerung beim direkten Öffnen dieses App-Repositories.
Produktplanung steht ausschließlich in `ROADMAP.md`. Vor jeder Änderung sind
diese Datei, `.agents/skills/work-in-nextcloud-app/SKILL.md`, bei
Verhaltensänderungen zusätzlich `.agents/skills/test-driven-change/SKILL.md`,
und `git status --short` vollständig zu lesen.

Die App ist Kategorie A ohne gemeinsame Laufzeitabhängigkeit (ADR 0001): kein LocalBase, keine flz_organization-Abhängigkeit — neue Apps dürfen LocalBase nicht nutzen (Umstellung auf flz_shared/flz_organization). Menü-Verankerung daher bewusst lokal und OCP-only: `StandaloneNavigationListener` (LoadAdditionalEntriesEvent) trägt den Eintrag „Kapazität“ ein, solange OrgSuite nicht aktiv ist; mit aktiver OrgSuite erscheint die App im FLZ-Suite-Bereich über die app-lokale ProductFamily-V1-Deklaration (`lib/ProductFamily/ProductFamily.php` + `ProductFamilyCapability`). Die App gehört zur Org-Suite (FLZ), nicht zu BR. Keine statische `<navigations>`-Deklaration in `info.xml`. Fachliche Cross-App-Verträge sind ausschließlich die öffentlichen, versionierten Event-Verträge in `PublicApi\V1`: `CapacityQueryEvent` (read-only, Konsument z. B. flz_akut, fail-closed per `class_exists`) und `AssistantContextQueryEvent` (Konsument ist flz_kapazitaet selbst für Kontext-Hinweise in der Vorschlagsanzeige — Einstiegsdatum/DPA/Team; Provider z. B. flzrecruitment oder ein geplantes DPA-Modul liefern fail-closed, ohne Listener bleiben die Hints leer). Ohne installierte App bzw. ohne Listener bleibt das jeweilige Ergebnis leer und erteilt keine Rechte. Direkte Fremdtabellen-, private AppConfig-, interne Klassen-, Controller-, Asset- oder Dateipfadzugriffe anderer Apps sind verboten.

## Fach- und Sicherheitsvertrag

- Deny by default: Jede Person darf ausschließlich eigene Kapazitäten lesen und schreiben. „Büro“ ist über native Nextcloud-Gruppen in der AppConfig `office_groups` (kommagetrennt, Default `Buero,EB` — die Rollen „office“ und „eb“ der Organisationsdefinition (flz_organization) — bis zur ersten admin-seitigen Speicherung) konfiguriert und darf alle Kapazitäten lesen sowie für beliebige bestehende Nutzer anlegen/löschen. Explizites Leeren der Konfiguration schaltet Büro-Rechte ab; dann hat niemand Büro-Rechte.
- Autorisierung erfolgt serverseitig vor jedem Lesen und Schreiben (`AccessService`), schreibende Endpunkte bleiben CSRF-geschützt und mit `NoAdminRequired` versehen.
- Eine Kapazität besteht aus Assistenz-UID, Kalendertag (Instanz-Zeitzone), optionaler Einschränkung (leer = alle Schichten des Tages; sonst kanonische Komma-Liste aus früh/spaet/tag/nacht mit ODER-Semantik, z. B. frueh,nacht für Nacht + Früh) und einer kurzen Notiz (max. 500 Zeichen, keine Diagnosen, keine Kommunikationsinhalte).
- PersonalData- und ProcessingMetadataProvider werden mit jeder Daten- oder Rechteänderung vollständig mitgeführt; der Processing-Katalog liegt in `resources/privacy-processing.json`.
- Zeitzone ist immer die in den Nextcloud-Systemeinstellungen hinterlegte Instanz-Zeitzone (`IConfig` system `timezone`), nie Browser-lokal.

## Tests und Abschluss

- Lokalisierung (ZM-06): Sichtbare Texte ausschließlich über Nextcloud-l10n — deutsche Quelltexte via `IL10N::t()`/`window.t('flz_kapazitaet', …)`, Kataloge `l10n/en.*` und `l10n/en_GB.*` (Englisch); technische IDs, Badge-Buchstaben und Schicht-IDs bleiben unübersetzt. `tests/Ui/L10nCatalogContractTest.php` erzwingt das Rohtext-Gate (siehe `docs/l10n-inventory.md`).


Schnelle PHP-Suite: `php tests/run.php`. JavaScript-Suite: `node tests/run-js.mjs`. DDEV-/`occ`-Änderungen, Commit, Push, Release und Deployment benötigen ausdrückliche Freigabe. Abschlussberichte nennen geänderte Dateien, ausgeführte und ausgelassene Checks, Risiken und den Git-Status.

## Dokumentenverantwortung

- `README.md`: aktueller nutzbarer Stand, Betrieb, Tests und Dokumentationsindex.
- `ROADMAP.md`: ausschließlich offene oder gesondert freizugebende Arbeit.
- `CHANGELOG.md`: abgeschlossene Änderungen.
- `docs/architecture.md`: geltende fachliche und technische Verträge.
- `docs/manual-acceptance.md`: wiederholbare manuelle Prüfung.
- `AGENTS.md`: verbindliche Arbeits-, Sicherheits-, Architektur- und Prüfregeln.

<!-- APP-AGENTS-GOVERNANCE:START -->
## Bedienungsbeständigkeit

„Was funktioniert, darf bleiben“ (verbindlich ab 2026-12-04): Bewährte
Navigation, Bezeichnungen, Position und Reihenfolge häufig benutzter
Bedienelemente, Symbole, semantische Farben, Standardwerte und Interaktionen
bleiben erhalten; sichtbare Änderungen brauchen einen konkreten Nutzen und
erfolgen als kleinste wirksame Änderung. Die vollständige Regel steht im
lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and accessibility
contract“). Das Release-Gate „Bedienungsregression“ ist in
`docs/manual-acceptance.md` verankert; wesentliche geplante Änderungen am
erlernten Bedienablauf benötigen vor regulärer Umsetzung bzw. Veröffentlichung
die explizite Freigabe durch Simon.

## Parent-Governance-Vertrag: 2

- Die für dieses Subrepository anwendbaren Regeln des Parent-Workspaces sind
  verbindlich. Dazu gehören insbesondere app-übergreifende ADRs und
  öffentliche Verträge, Repositorygrenzen sowie Workspace-, Delivery- und
  Release-Gates.
- Diese lokale `AGENTS.md` und die lokalen Skills bleiben die vollständige,
  ohne Parent-Checkout arbeitsfähige Repository-Steuerung. Die anwendbaren
  Parent-Regeln werden dafür hier oder in den lokalen Skills mitgeführt.
- Repository-lokale Regeln dürfen Parent-Verträge konkretisieren und verschärfen,
  aber nicht abschwächen oder umgehen.
- Bei einem Widerspruch gilt bis zur Klärung die strengere Regel. Die Arbeit
  stoppt, bis die kanonische Quelle bestimmt, die Regelprojektionen
  synchronisiert und eine erforderliche Entscheidung dokumentiert ist.
- Ist der Parent-Workspace nicht verfügbar, bleibt die lokale Steuerung
  wirksam. Vor Cross-App-, Release- oder Delivery-Arbeit muss ein vermuteter
  neuerer Parent-Stand oder eine Regelungslücke zuerst gegen den Parent
  geprüft werden.

### Entwicklungsphase und Kompatibilitätsbedarf

Entscheidung vom 5. September 2026: Das Gesamtprojekt befindet sich vollständig
in der Entwicklung. Es gibt kein PROD, keinen produktiven Datenbestand und
keinen bereits betriebenen Bestand mit zu erhaltendem Upgradepfad. STAGING
ist eine wegwerfbare Entwicklungs- und Integrationsumgebung und darf im
konkret beauftragten Reinstall vollständig neu aufgebaut werden. Wenige
externe Testnutzer ändern diese Einordnung nicht.
Klarstellung (2026-12-19): „Kein PROD" bezieht sich auf die Entwicklungsphase
dieses Workspaces. Davon unberührt sind freigegebene Store-Apps, die gemäß
ADR 0005 Production sind und produktive Instanzen betreiben.

Vor einer Datenmigration, Legacy-Unterstützung, Compatibility Layer,
Deprecated API, Dual-Read/Dual-Write, einem Altschema-Fallback, Übergangsformat
oder der Unterstützung historischer Entwicklungsstände wird geprüft:

1. Wurde der betroffene Zustand jemals produktiv eingesetzt?
2. Benötigen reale Daten oder Nutzer seine Erhaltung?
3. Gibt es einen anderen konkreten technischen Erhaltungsgrund, insbesondere
   einen geltenden Plattform- oder externen API-Vertrag?

Sind alle relevanten Antworten nein, ist die saubere Breaking-Change-/
Reinstall-Lösung der Standard. Frühere rein interne Entwicklungsstände
begründen weder Abwärtskompatibilität noch eine Deprecationfrist.
Entwicklungsschemata dürfen durch ein kanonisches Installationsschema ersetzt,
alte interne APIs und Konfigurationsformate samt ausschließlich dafür
benötigten Adaptern und Tests entfernt werden. Architekturqualität und der
saubere Zielzustand haben Vorrang. Nextclouds nötige Installationsmigrationen
bleiben erhalten; ein Verzeichnisname `Migration` beweist keine Altlast.

Breaking Changes werden im selben Änderungskontext vollständig durchgezogen:
betroffene Provider, Consumer, standardisierte APIs, Vertragsversionen,
Metadaten, Tests und Dokumentation müssen zusammenpassen. Unterstützte
Nextcloud-/openDesk-Plattformverträge, externe Standards, Autorisierung und
Datenschutz gelten unverändert. Fehlende oder inkompatible optionale Provider
bleiben kontrolliert sichtbar. Ein Reinstall erlaubt keine privaten
Fremdtabellenzugriffe oder parallel erfundenen Plattformmechanismen.

Vor destruktiver Arbeit werden die tatsächlich benötigten externen
Testidentitäten, Gruppen, Rollen und nicht reproduzierbaren Testdaten gezielt
gesichert oder über bestehende native Setup-Strukturen reproduzierbar gemacht.
Echte Personen- und Zugangsdaten bleiben außerhalb von Git. Diese begrenzte
Sicherung begründet keine allgemeine Legacy-Unterstützung. Ein Reinstall
bleibt ein normaler unterstützter Entwicklungsweg; der vorhandene
Compatibility-Workflow besitzt den Fresh-Install-Nachweis, dessen aktueller
Belegstatus in `docs/workspace.md` beschrieben ist.

Diese Phase endet ausschließlich durch einen ausdrücklich dokumentierten,
von Simon freigegebenen **Production-Readiness-/Production-Freeze-Entscheid**.
Ein Release Candidate, eine Versionsnummer, ein Staging-Deployment oder ein
externer Testzugang lösen den Wechsel nicht aus. Der Entscheid wird in dieser
kanonischen Lifecycle-Quelle mit Datum, Geltungsbereich und betroffenem
Versions-/Datenstand festgehalten und in die lokale Steuerung projiziert.
Dann werden Upgradepfade, Datenbankmigrationen, Persistenz, Backup/Restore,
Rollback, Release-/API-Kompatibilitätszusagen, Deployment-/Freigabeprozess und
PROD→STAGING/COPY-Strategie neu bewertet. Eine vollständige PROD-Governance
wird jetzt nicht vorweggenommen.

Diese Regel entscheidet den Kompatibilitätsbedarf, erweitert aber keinen
Repository-Schreibauftrag und ersetzt keine Freigabe für eine konkrete
destruktive Aktion. Lokale Regelprojektionen folgen dem bestehenden
`docs/parent-governance-contract.md`; ein unsynchronisierter Einzel-Checkout
darf keinen abweichenden Phasenstand stillschweigend annehmen.

### Prüfaufwand

- Vor einem neuen Test, Scan, Linter, Architektur- oder Systemcheck wird
  geprüft, welcher bestehende Check dieselbe Eigenschaft bereits nachweist.
  Diesen erweitern oder sein nachweislich passendes Ergebnis wiederverwenden;
  ein zusätzlicher Check braucht eine benannte zusätzliche Fehlerklasse oder
  Vertrauensgrenze. Gleicher Input, gleiche Prüfung, gleiche Fehlerklasse und
  gleiche Phase begründen keinen zweiten Lauf. Gestaffelte Unit-, Contract-
  und Runtime-Nachweise bleiben erhalten. Die dokumentierten lokalen
  Prüfeinstiege bestimmen Umfang und Ergebnisgültigkeit.
<!-- APP-AGENTS-GOVERNANCE:END -->

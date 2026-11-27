# L10N-Inventar – Kapazitätsmeldungen (flz_kapazitaet)

Stand: migriert (ZM-06). Quellsprache ist Deutsch (Suite-Konvention); sichtbare
Texte sind mit `IL10N::t()` bzw. `window.t('flz_kapazitaet', …)` markiert; die
Kataloge `l10n/en.json`/`en.js` und `l10n/en_GB.json`/`en_GB.js` liefern
Englisch. Ohne Katalogeintrag greift der deutsche Quelltext; die Locale kommt
aus Nextcloud (`OC.getLocale()`, serverseitig `config.php locale`), fachlicher
Fallback `de-DE`.

## Unveränderte Maschinenverträge

- App-ID, Routen, DOM-IDs, CSS-Klassen, Badge-Buchstaben (•/F/S/T/N), Schicht-IDs
  (`frueh`/`spaet`/`tag`/`nacht`), CSV-Header und interne Schlüssel bleiben
  sprachunabhängig. Gruppen-IDs und Default-Gruppennamen sind Konfiguration.
- Datumsformatierung clientseitig über die erkannte Nextcloud-Locale
  (`OC.getLocale()`), Zeitzone bleibt die Instanz-Zeitzone.

## Sichtbare Texte

- `templates/index.php`, `templates/admin.php` via `p($l->t(...))`.
- `js/app.js`, `js/admin-settings.js` via `translate('flz_kapazitaet', ...)`
  (Fallback ohne `window.t` liefert den deutschen Quelltext mit Interpolation).
- `lib/Listener/StandaloneNavigationListener.php` (`Kapazität`),
  `lib/Settings/AdminSection.php`, `lib/Controller/*` (Fehlermeldungen inkl.
  Service-Ausnahmen via `t($e->getMessage())`), `appinfo/info.xml`.

`tests/Ui/L10nCatalogContractTest.php` erzwingt Katalogvollständigkeit für alle
`t()`-Schlüssel und Ausnahmetexte.

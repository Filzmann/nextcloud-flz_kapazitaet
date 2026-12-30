# Manuelle Abnahme – Kapazitätsmeldungen (flz_kapazitaet)

Version 1.1 – unausgefüllte Prüfvorschrift. Lokale Einträge besitzen keinen Freigabestatus.

## Kopfdaten

| Feld | Eintrag |
| --- | --- |
| App | flz_kapazitaet |
| Version | 1.1 |
| Umgebung | lokales DDEV (nextcloud-dev) |
| Zeitzone | Instanz-Zeitzone aus den Nextcloud-Systemeinstellungen |

## Prüfungen

| ID | Prüfung | Ergebnis | Warum/Beleg/Abweichung |
| --- | --- | --- | --- |
| KAP-01 | Nicht-Büro-Nutzer sieht in `GET /api/state` nur eigene Kapazitäten (`capacities` nur `mine = true`) | [ ] | |
| KAP-02 | Büro-Nutzer (Gruppe aus `office_groups`) sieht alle Kapazitäten | [ ] | |
| KAP-03 | `POST /api/capacities` für fremde UID ohne Büro-Recht → 403; mit Büro-Recht → 200; unbekannte UID → 400 | [ ] | |
| KAP-04 | Schreibende Endpunkte ohne gültigen CSRF-Token → abgelehnt | [ ] | |
| KAP-05 | Bulk-Erfassung legt mehrere Kapazitäten in einem Request an (`POST /api/capacities/bulk`) | [ ] | |
| KAP-06 | Ungültiger Tag (z. B. `31.02.2026`, `2026-2-1`) und ungültige Einschränkung (auch ungültiger Bestandteil einer Kombination wie `frueh,quatsch`) → 400 | [ ] | |
| KAP-07 | Notiz > 500 Zeichen → 400 | [ ] | |
| KAP-08 | Löschen fremder Kapazität ohne Büro-Recht → 403, mit Büro-Recht → 200 | [ ] | |
| KAP-09 | Monatsmatrix zeigt Badges (•/F/S/T/N, Kombinationen z. B. F+N) mit Name direkt in der Zelle an den richtigen Tagen (eine Kapazitäten-Spalte genügt); Default „Tage als Zeilen“, Toggle „Tage als Spalten“ (eine Zeile); Klick löscht nur bei eigener Kapazität oder als Büro | [ ] | |
| KAP-10 | Kapazität mit Einschränkung `nacht` erscheint in flz_akut-Suchbogen nur an Nachtschichten (> Hälfte 00:00–06:00 Uhr), `tag` nur an Tagschichten, `frueh`/`spaet` nach Beginn vor/ab 12:00 Uhr Instanz-Zeit; Kombination `frueh,nacht` erscheint an Früh- UND Nachtschichten (ODER, Badge F+N), nicht an reinen Spätschichten | [ ] | |
| KAP-11 | Ohne installierte flz_kapazitaet liefert der flz_akut-Suchbogen keine Kapazitäts-Badges (fail-closed, kein Fehler) | [ ] | |
| KAP-12 | Art.-15-Auskunft (flz_data_protection) enthält die Kapazitäten der betroffenen Person | [ ] | |
| KAP-15 | `GET /api/users?q=…` liefert `users` (max. 20), `truncated` und `hints`; bei >20 Treffern zeigt die Vorschlagliste „… bitte Suche eingrenzen“ (nicht wählbar); mit Provider-Listener erscheinen Badges „neu seit …“/„Team …“/„DPA“, Sortierung: Neu-Einsteiger vorn, dann Team im Büro; ohne Listener keine Hints, kein Fehler | [ ] | |
| KAP-14 | Erfassungs-Overlay: Plus-Button „+ Neue Kapazität“ oberhalb der Monatsmatrix öffnet das Dialog (showModal), Schließen/Backdrop schließt, Speichern schließt mit; Assistenz-Feld ist genau einmal oben Combobox-Suchfeld (Eingabe -> Vorschlagliste, Klick/Enter übernimmt UID, Escape schließt) und gilt für alle Zeilen; Zeilen-Spalten nur Tag/Einschränkung/Notiz; ohne Assistenz kein POST (Status-Hinweis); Mehrfachauswahl (z. B. Nacht + Früh anhaken) wird als `frueh,nacht` (kanonisch sortiert) gespeichert und in Liste/Matrix als „Früh + Nacht“ bzw. Badge F+N mit Name in der Zelle angezeigt; POST-Antwort ist JSON-serialisierbar (kein 503) | [ ] | |
| KAP-21 | `GET /api/users?q=` liefert als Büro Treffer nach UID/Anzeigename (max. 20), ohne Büro nur den eigenen Datensatz | [ ] | |
| KAP-22 | `PUT /api/admin/retention` ohne DSB-Gruppe → 403 und keine Änderung; als DSB 1–365 → 200, Werte außerhalb → 400 | [ ] | |
| KAP-16 | RetentionJob löscht nur Kapazitäten, deren Tag + Frist (Default 30) abgelaufen ist (Stichtag in Instanz-Zeitzone); Kapazität vom Vortag bleibt bei Frist 30 erhalten | [ ] | |
| KAP-17 | flz_data_protection zeigt Policy `capacity_report_retention` und abgelaufene Kapazitäten als REVIEW; Art.-15-Auskunft nennt die Retention-Frist | [ ] | |
| KAP-18 | Admin-Settings: Büro-Gruppen speichern validiert gegen existierende Gruppen (unbekannt → 400); nur NC-Admin darf speichern/lesen (sonst 403); Frist-Formular nur als DSB sichtbar/änderbar | [ ] | |
| KAP-19 | Menü: OrgSuite inaktiv → Eintrag „Kapazität“ (Order 87) im App-Menü; OrgSuite aktiv → Eintrag im FLZ-Suite-Bereich, nicht doppelt im App-Menü; App muss für den Nutzer aktiviert sein (ggf. einmal neu einloggen) | [ ] | |
| KAP-20 | Default-Zugriff: frische Instanz ohne gespeicherte `office_groups` — Mitglied „Buero“ oder „EB“ (Rollen office/eb der Organisationsdefinition) sieht alle Kapazitäten; Admin-Leerwert schaltet Büro-Rechte ab | [ ] | |

| KAP-23 | Ersteller einer fremden Kapazität erhält in der Art.-15-Auskunft nur den eigenen Erfassungsbezug; fremde UID, Tag, Einschränkung und Notiz fehlen. Eigene Kapazitäten enthalten keine fremde Erstellerkennung; zurückgehaltene eigene Notizinhalte erscheinen als partial mit Prüfhinweis | [ ] | |
| KAP-24 | Oberfläche bietet keinen CSV-Export an; Export-Route ist auf JSON beschränkt (kein CSV registriert) | [ ] | |
| KAP-25 | Berechtigungsmatrix zeigt eigene Kapazitätsrechte, konfigurierte Bürorechte, DSB-Retention und technische Admin-Einstellungen; bei leeren Bürogruppen keine Fremdzugriffsregel und kein fachlicher Admin-Vollzugriff | [ ] | |

Änderung 1.1: CSV-Fall KAP-13 entfällt; die jeweils zweite Vergabe von KAP-14/KAP-15 wurde zu KAP-21/KAP-22 korrigiert.

## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `8a7f623` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `8a7f623`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; App-Root sichtbar, Bezeichnung „Kapazität“ korrekt (semantischer Smoke; repo-eigenes Modul bleibt das tiefere Legacy-Flow). Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | KAP-01: Nicht-Büro-Nutzer sieht in `GET /api/state` nur eigene Kapazitäten (`capacities` nur `mine = true`) | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | KAP-02: Büro-Nutzer (Gruppe aus `office_groups`) sieht alle Kapazitäten | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | KAP-03: `POST /api/capacities` für fremde UID ohne Büro-Recht → 403; mit Büro-Recht → 200; unbekannte UID → 400 | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | KAP-04: Schreibende Endpunkte ohne gültigen CSRF-Token → abgelehnt | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | KAP-05: Bulk-Erfassung legt mehrere Kapazitäten in einem Request an (`POST /api/capacities/bulk`) | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | KAP-06: Ungültiger Tag (z. B. `31.02.2026`, `2026-2-1`) und ungültige Einschränkung (auch ungültiger Bestandteil einer Kombination wie `frueh,quatsch`) → 400 | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flz_kapazitaet enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flz_kapazitaet/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- Locale-Bug gefunden und gefixt (`OC.getLocale()` liefert `de_DE`, Intl braucht `de-DE`; Commit). Danach `tests/browser-ddev-smoke.sh` bis zur Truncation-Assertion: schlägt fehl, weil die Demo-Instanz sehr viele synthetische Nutzer hat und die Suche nach „a“ serverseitig truncatet (datenmengenabhängig, kein App-Fehler). `+ Neue Kapazität` per CDP verifiziert (openDialog-Guard, Commit).

In diesem Lauf behobene Befunde (separate Commits, lokal): showModal-Guard gegen InvalidStateError bei bereits offenem Dialog (flz_akut, flz_kapazitaet, brsprechstundenbuch, flzcalendar, flzrecruitment, flzroom); orgsuite-Katalog-Test; flz_prognose-Template-Parsefehler; flz_kapazitaet-Locale; flz_akut-CSS-Reihenfolge.

Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flz_kapazitaet
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.

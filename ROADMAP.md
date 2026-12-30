# Roadmap
- Backup-/Restore-Verhalten bleibt PRIVACY-DECISION-REQUIRED (kundenlokaler IT-Betrieb).

## Vormerkungen (noch nicht beauftragt)

- **Kontext-Hinweis DPA**: Provider für `AssistantContextQueryEvent` (`dpa=true`), sobald das DPA-Modul existiert. Auslöser: DPA-Modul produktiv.
- **DPA-Kapazitäts-Highlight (Consumer)**: Umgesetzt — `DpaCapacityService` konsumiert fail-closed den öffentlichen flz_dpa-V1-Vertrag `dpa-case-capacity` (`DpaCapacityProvider`), `GET /api/state` liefert Abschnitt `dpa` (nur eigene Fälle), UI hebt die gebundene Gesamtkapazität über der Liste hervor. Verbleibend: Schichtangebots-Logging in flzplaner/flzcalendar/flz_akut (je eigenes Repo, eigener Auftrag).
- **Kontext-Hinweis Einstiegsdatum**: Provider aus flzrecruitment (`plannedStartDate` einer `hired`-Bewerbung als `entryDate`), erst wenn entschieden ist, Bewerber*innen auf Nextcloud-User zu mappen. Auslöser: diese Entscheidung.
- Team-Hinweis ist umgesetzt: flz_organization hört auf `AssistantContextQueryEvent` und liefert das ASN-Team im Büro des eingeloggten Nutzers über den öffentlichen flzplaner-V1-Katalog.
- Zertifikats-PR nextcloud/app-certificate-requests#1572 gestellt 2026-12-08 (Branch `cert-flz_kapazitaet`, DCO grün, AI-Section vollständig) — wartet auf Review/Merge (Vorsorge für künftiges Store-Ziel; aktuell nur Bundle-Komponente).

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flz_kapazitaet.md, review-2026-12-06.md)

### MKT-KAP-01 – CSV-/maschinenlesbaren Export re-evaluieren und Entscheidung dokumentieren

- Aufgabe: Re-Evaluierung des früher entfernten CSV-/maschinenlesbaren Exports (Commit `ad5eefc`); Art. 20 DSGVO / EU Data Act ab 12.09.2027 erhöhen den Portabilitätsdruck — die Entscheidung (Wiedereinbau oder bewusster Verzicht) dokumentieren.
- Begründung: `docs/market-analysis/produkte/flz_kapazitaet.md` stuft Portabilität/Export aktuell als „nein" ein (CSV-Export in `ad5eefc` entfernt) und empfiehlt, Export/Portabilität angesichts Art. 20 DSGVO / Data Act Art. 25 zu klären (`docs/market-analysis/recherche/marktgroessen-de-eu.md` Q54).
- Status: entschieden 2026-12-07 (Simon): **Wiedereinbau** — maschinenlesbarer Eigenexport per `GET /api/export/{json|csv}` (alle eigenen Kapazitätsmeldungen, serverseitig auf die angemeldete UID begrenzt) ist umgesetzt (additiv, TDD `tests/Domain/CapacityWorkflowExportTest.php`, l10n, privacy-processing.json, HANDBUCH). Art. 20 DSGVO / Data Act sind damit abgedeckt.
- Gate: Freigabe Simon (erteilt 2026-12-07)

### MKT-KAP-02 – Produkt-Bundles `flz-product-flz_kapazitaet-*` aktivieren

- Aufgabe: Produkt-Bundles (`flz-product-flz_kapazitaet-*` in `dist/`) aktivieren, sobald flz_akut als Consumer produktiv ist.
- Begründung: `docs/market-analysis/produkte/flz_kapazitaet.md` nennt das fehlende Produkt-Bundle als Lücke und empfiehlt die Weiterentwicklung nur als Suite-/Bundle-Komponente (P3, „nur mit Consumern wertvoll", `docs/market-analysis/roadmap-empfehlungen.md` §1–2).
- Status: offen
- Gate: Freigabe Simon

### MKT-KAP-03 – Backup-/Restore-Verhalten klären (PRIVACY-DECISION-REQUIRED)

- Aufgabe: Das Backup-/Restore-Verhalten (`PRIVACY-DECISION-REQUIRED`, kundenlokaler IT-Betrieb) fachlich klären und entscheiden.
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` §6 listet flz_kapazitaet Backup/Restore als `PRIVACY-DECISION-REQUIRED`-Gate vor Vermarktung (`[FACT Inventare]`, siehe `docs/market-analysis/inventar/flz_kapazitaet.md`).
- Status: offen
- Gate: Freigabe Simon

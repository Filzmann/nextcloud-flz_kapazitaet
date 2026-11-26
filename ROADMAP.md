# Roadmap
- Backup-/Restore-Verhalten bleibt PRIVACY-DECISION-REQUIRED (kundenlokaler IT-Betrieb).

## Vormerkungen (noch nicht beauftragt)

- **Kontext-Hinweis DPA**: Provider für `AssistantContextQueryEvent` (`dpa=true`), sobald das DPA-Modul existiert. Auslöser: DPA-Modul produktiv.
- **Kontext-Hinweis Einstiegsdatum**: Provider aus flzrecruitment (`plannedStartDate` einer `hired`-Bewerbung als `entryDate`), erst wenn entschieden ist, Bewerber*innen auf Nextcloud-User zu mappen. Auslöser: diese Entscheidung.
- Team-Hinweis ist umgesetzt: flz_organization hört auf `AssistantContextQueryEvent` und liefert das ASN-Team im Büro des eingeloggten Nutzers über den öffentlichen flzplaner-V1-Katalog.

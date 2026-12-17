# Kapazitätsmeldungen

Monatliche Kapazitätsmeldungen der Assistenzen an die Büros.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Erfasst, an welchen Tagen Assistentinnen im laufenden oder kommenden Monat noch arbeiten könnten (alle Schichten oder eingeschränkt auf früh/spät/Tag/Nacht) und stellt passende Kapazitäten der Akutschichtvermittlung bereit.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

Die wichtigsten Bedienschritte im Überblick:

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

**Datenexport „Meine Kapazitätsmeldungen" (Art. 20 DSGVO / EU Data Act):** Über
`GET /api/export/json` oder `GET /api/export/csv` laden Sie alle Ihre eigenen
Kapazitätseinträge als maschinenlesbare Datei herunter (JSON bzw. CSV mit den
Spalten `id`, `assistant_uid`, `day`, `restriction`, `note`, `created_at`,
`updated_at`). Der Export enthält ausschließlich Ihre eigenen Einträge; die
Prüfung erfolgt serverseitig an der angemeldeten Sitzung.

## Für Administratorinnen und Administratoren

Die App wird in der App-Verwaltung von Nextcloud aktiviert und im eigenen
Admin-Bereich der App eingerichtet und konfiguriert.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.

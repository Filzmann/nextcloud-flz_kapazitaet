<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Privacy;

use OCA\FlzDataProtection\PublicApi\V1\PersonalDataEntry;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataPage;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataProvider;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\ProviderDescriptor;

final class KapazitaetPersonalDataProvider implements PersonalDataProvider {
    public function __construct(private KapazitaetPrivacySource $source) {}

    public function descriptor(): ProviderDescriptor {
        return new ProviderDescriptor('flz_kapazitaet', 'Kapazitätsmeldungen', '1.0', ['nextcloud-user'], ['personal-data'], 500);
    }

    public function collect(PersonalDataRequest $request): PersonalDataPage {
        if ($request->subject()->subjectType() !== 'nextcloud-user') return new PersonalDataPage('not_applicable');
        if ($request->cursor() !== null) throw new \InvalidArgumentException('Cursor-Paging wird nicht unterstützt.');
        $rows = $this->source->forSubject($request->subject()->subjectId(), $request->pageLimit() + 1);
        $partial = count($rows) > $request->pageLimit();
        if ($partial) $rows = array_slice($rows, 0, $request->pageLimit());
        $entries = array_map(static fn(array $row): PersonalDataEntry => new PersonalDataEntry(
            categoryId: 'capacity-report',
            categoryLabel: 'Kapazitätsmeldung',
            reference: 'capacity:' . (int)$row['id'],
            summary: 'Kapazitätsmeldung für ' . (string)$row['day'] . ($row['restriction'] !== '' ? ' (' . (string)$row['restriction'] . ')' : ' (alle Schichten)'),
            purpose: 'Einsatzplanung: an welchen Tagen die Assistenz im laufenden/kommenden Monat noch arbeiten könnte',
            source: 'Eingabe der betroffenen Person oder berechtigter Bürorollen (native Gruppen aus AppConfig office_groups)',
            recipientCategories: ['Berechtigte Bürorollen', 'Akutschichtvermittlung (read-only über CapacityQueryEvent V1)'],
            retention: 'Automatisch nach konfigurierter Frist (Default 30 Tage) nach Ablauf des Kapazitätstags via RetentionJob; zusätzlich jederzeit manuell durch betroffene Person oder Büro sowie auf Antrag (Einwilligungs-Widerruf)',
            thirdCountryTransfer: 'Die App selbst übermittelt keine Daten an Drittländer.',
            automatedDecision: 'Keine automatisierte Personalentscheidung; die Vermittlung erfolgt durch Personen.',
            thirdPartyContentNotice: 'Freitext kann Angaben anderer Personen enthalten und wird nur den berechtigten Rollen angezeigt.',
            attributes: ['Assistenz-UID' => (string)$row['assistant_uid'], 'Tag' => (string)$row['day'], 'Einschränkung' => (string)$row['restriction'], 'Notiz' => (string)($row['note'] ?? ''), 'Erfasst von' => (string)$row['created_by'], 'Erfasst am' => (string)$row['created_at']],
        ), $rows);
        return $entries === [] ? new PersonalDataPage('not_applicable') : new PersonalDataPage($partial ? 'partial' : 'complete', $entries, $partial ? ['Ausgabelimit erreicht.'] : []);
    }
}

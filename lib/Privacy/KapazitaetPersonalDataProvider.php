<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Privacy;

use OCA\FlzDataProtection\PublicApi\V1\PersonalDataEntry;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataPage;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataProvider;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\ProviderDescriptor;

final class KapazitaetPersonalDataProvider implements PersonalDataProvider
{
    public function __construct(private KapazitaetPrivacySource $source)
    {
    }

    public function descriptor(): ProviderDescriptor
    {
        return new ProviderDescriptor('flz_kapazitaet', 'Kapazitätsmeldungen', '1.0', ['nextcloud-user'], ['personal-data'], 500);
    }

    public function collect(PersonalDataRequest $request): PersonalDataPage
    {
        if ($request->subject()->subjectType() !== 'nextcloud-user')
        {
            return new PersonalDataPage('not_applicable');
        }
        if ($request->cursor() !== null)
        {
            throw new \InvalidArgumentException('Cursor-Paging wird nicht unterstützt.');
        }
        $subjectUid = $request->subject()->subjectId();
        $rows = $this->source->forSubject($subjectUid, $request->pageLimit() + 1);
        $partial = count($rows) > $request->pageLimit();
        if ($partial)
        {
            $rows = array_slice($rows, 0, $request->pageLimit());
        }
        $entries = [];
        $notesWithheld = false;
        foreach ($rows as $row)
        {
            // Erstellerschaft allein erteilt keinen Zugriff auf die Kapazität einer anderen Person.
            $ownCapacity = (string)$row['assistant_uid'] === $subjectUid;
            $ownCreation = (string)$row['created_by'] === $subjectUid;
            if (!$ownCapacity && !$ownCreation)
            {
                continue;
            }
            $attributes = [];
            if ($ownCapacity)
            {
                $notesWithheld = $notesWithheld || (string)($row['note'] ?? '') !== '';
                $attributes = [
                    'Assistenz-UID' => $subjectUid,
                    'Tag' => (string)$row['day'],
                    'Einschränkung' => (string)$row['restriction'],
                ];
            }
            if ($ownCreation)
            {
                $attributes['Erfasst von'] = $subjectUid;
            }
            $attributes['Erfasst am'] = (string)$row['created_at'];
            $summary = $ownCapacity
                ? 'Kapazitätsmeldung für ' . (string)$row['day'] . ($row['restriction'] !== '' ? ' (' . (string)$row['restriction'] . ')' : ' (alle Schichten)')
                : 'Eigene Erfassungsreferenz einer Kapazitätsmeldung';
            $entries[] = new PersonalDataEntry(
                categoryId: 'capacity-report',
                categoryLabel: 'Kapazitätsmeldung',
                reference: 'capacity:' . (int)$row['id'],
                summary: $summary,
                purpose: 'Einsatzplanung: an welchen Tagen die Assistenz im laufenden/kommenden Monat noch arbeiten könnte',
                source: 'Eingabe der betroffenen Person oder berechtigter Bürorollen (native Gruppen aus AppConfig office_groups)',
                recipientCategories: ['Berechtigte Bürorollen', 'Akutschichtvermittlung (read-only über CapacityQueryEvent V1)'],
                retention: 'Automatisch nach konfigurierter Frist (Default 30 Tage) nach Ablauf des Kapazitätstags via RetentionJob; zusätzlich jederzeit manuell durch betroffene Person oder Büro sowie auf Antrag (Einwilligungs-Widerruf)',
                thirdCountryTransfer: 'Die App selbst übermittelt keine Daten an Drittländer.',
                automatedDecision: 'Keine automatisierte Personalentscheidung; die Vermittlung erfolgt durch Personen.',
                thirdPartyContentNotice: 'Fremde Nutzerkennungen und Freitextnotizen werden zum Schutz Dritter nicht automatisch ausgegeben. Notizinhalte benötigen eine gesonderte Prüfung; eigene Erfassungsreferenzen enthalten keine fremden Kapazitätsangaben.',
                attributes: $attributes,
            );
        }
        $warnings = $partial ? ['Ausgabelimit erreicht.'] : [];
        if ($notesWithheld)
        {
            $warnings[] = 'Notizinhalte benötigen vor der Auskunft eine gesonderte Drittpersonenprüfung.';
        }
        return $entries === []
            ? new PersonalDataPage('not_applicable')
            : new PersonalDataPage($partial || $notesWithheld ? 'partial' : 'complete', $entries, $warnings);
    }
}

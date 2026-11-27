<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Privacy;

use OCA\FlzDataProtection\PublicApi\V1\RetentionCandidate;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPolicy;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPreviewPage;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPreviewRequest;
use OCA\FlzDataProtection\PublicApi\V1\RetentionProvider;
use OCA\FlzDataProtection\PublicApi\V1\RetentionProviderDescriptor;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Service\RetentionService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;

/** Retention-Provider V1: Kapazitätstag + konfigurierte Frist (Default 30 Tage, nur DSB änderbar). */
final class KapazitaetRetentionProvider implements RetentionProvider {
    public const POLICY = 'capacity_report_retention';

    public function __construct(private CapacityStore $store, private RetentionSettingsService $settings, private RetentionService $retention) {}

    public function descriptor(): RetentionProviderDescriptor {
        return new RetentionProviderDescriptor('flz_kapazitaet', 'Kapazitätsmeldungen', '1.0', 500);
    }

    public function policies(): array {
        return [new RetentionPolicy(self::POLICY, 'Kapazitätsmeldungen', 'Einsatz- und Kapazitätsplanung auf Basis freiwilliger Meldung (Einwilligung)', 'SUBJECT_EVENT', $this->settings->days(), 'REVIEW', '1.0')];
    }

    public function preview(RetentionPreviewRequest $request): RetentionPreviewPage {
        if ($request->policyId() !== self::POLICY) throw new \InvalidArgumentException('Unbekannte Retention-Richtlinie.');
        if ($request->cursor() !== null) throw new \InvalidArgumentException('Cursor-Paging wird nicht unterstützt.');
        $evaluated = new \DateTimeImmutable($request->evaluatedAt());
        $cutoff = $this->retention->cutoffDay($evaluated);
        $items = [];
        foreach ($this->store->listAll() as $row) {
            $day = $row['day'] instanceof \DateTimeInterface ? $row['day']->format('Y-m-d') : (string)$row['day'];
            $expires = (new \DateTimeImmutable($day))->modify('+' . $this->settings->days() . ' days');
            if (strcmp($day, $cutoff) >= 0) continue; // noch nicht abgelaufen
            if (count($items) >= $request->limit()) break;
            $items[] = new RetentionCandidate(self::POLICY, 'capacity:' . (int)$row['id'], $expires->format(DATE_ATOM), 'REVIEW', 'Kapazitätstag ' . $day . ' plus Frist ' . $this->settings->days() . ' Tage abgelaufen.', ['Assistenz-UID' => (string)$row['assistant_uid'], 'Tag' => $day]);
        }
        return new RetentionPreviewPage($items === [] ? 'not_applicable' : 'complete', $items);
    }
}

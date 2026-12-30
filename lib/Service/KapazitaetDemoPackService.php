<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert die synthetischen Demo-Kapazitäten des Demokontos
 * flz-demo-kapazitaet-1 und räumt sie vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und schreibgeschützte Gruppen werden vom
 * Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf
 * app-eigene Daten (Kapazitäten des Demokontos) und die über die gemeinsame
 * Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den
 * app-eigenen AppConfig-Status. Es werden ausschließlich synthetische Daten
 * angelegt; das entfernte dateibasierte Ausgabeformat wird nicht wieder eingeführt.
 */
final class KapazitaetDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flz_kapazitaet-demo';
    // Reale Rollengruppe statt Demo-Gruppe, damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'PFK';
    public const DEMO_MEMBER_UID = 'flz-demo-kapazitaet-1';
    private const ACTIVE_KEY = 'demo_content_active';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private CapacityStore $store,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array<string,mixed>,capacities:list<int>,created:int}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_MEMBER_UID,
                'displayName' => 'Demo Assistenz Kapazität',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);

        $capacityIds = [];
        foreach (self::demoCapacities() as $demo) {
            if ($this->store->findExisting(self::DEMO_MEMBER_UID, $demo['day'], $demo['restriction']) !== null) {
                continue; // idempotent: vorhandene Demo-Kapazität nicht duplizieren
            }
            $row = $this->store->insert([
                'assistant_uid' => self::DEMO_MEMBER_UID,
                'day' => new DateTimeImmutable($demo['day']),
                'restriction' => $demo['restriction'],
                'note' => $demo['note'],
                'created_by' => self::DEMO_MEMBER_UID,
                'created_at' => new DateTimeImmutable('now', new DateTimeZone('UTC')),
                'updated_at' => new DateTimeImmutable('now', new DateTimeZone('UTC')),
            ]);
            $capacityIds[] = (int)$row['id'];
        }

        $this->setActive(true);
        return ['accounts' => $accounts, 'capacities' => $capacityIds, 'created' => count($capacityIds)];
    }

    /**
     * Entfernt die app-eigenen Demo-Kapazitäten des Demokontos und ruft das
     * Cleanup der registrierten Demokonten/Demo-Gruppen des Packs auf.
     * Idempotent; Fremddaten werden weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedCapacities:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $deletedCapacities = $this->store->deleteForAssistant(self::DEMO_MEMBER_UID);
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedCapacities' => $deletedCapacities] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }

    /**
     * Ausschließlich synthetische Demo-Daten des Demokontos. Die Tage liegen im
     * kommenden Monat, damit die Retention sie nicht sofort wieder entfernt.
     * @return list<array{day:string,restriction:string,note:string}>
     */
    private static function demoCapacities(): array {
        $base = new DateTimeImmutable('first day of next month');
        return [
            [
                'day' => $base->modify('+2 days')->format('Y-m-d'),
                'restriction' => '',
                'note' => 'Demo: alle Schichten des Tages verfügbar',
            ],
            [
                'day' => $base->modify('+3 days')->format('Y-m-d'),
                'restriction' => 'frueh',
                'note' => 'Demo: nur Frühschicht',
            ],
            [
                'day' => $base->modify('+4 days')->format('Y-m-d'),
                'restriction' => 'nacht',
                'note' => 'Demo: nur Nachtschicht',
            ],
            [
                'day' => $base->modify('+6 days')->format('Y-m-d'),
                'restriction' => 'frueh,nacht',
                'note' => 'Demo: Früh- oder Nachtschicht',
            ],
        ];
    }
}

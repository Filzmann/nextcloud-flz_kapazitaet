<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
}

namespace OCP {
    if (!interface_exists(IServerContainer::class)) { interface IServerContainer { public function get(string $class); } }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzDpa\PublicApi\V1\DpaCapacityProvider;
    use OCA\FlzKapazitaet\Service\DpaCapacityService;
    use OCP\App\IAppManager;
    use OCP\IServerContainer;

    /*
     * Invariante: Der Consumer des öffentlichen flz_dpa-V1-Vertrags „dpa-case-capacity"
     * ist fail-closed (App deaktiviert, Vertragsklasse fehlt, Version nicht unterstützt,
     * Provider-Fehler, unsauberes Payload => leere Liste) und liefert nur eigene Datensätze
     * (employee_uid der angefragten Person) im normalisierten Vertragsformat.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $appManager = static function (bool $enabled): IAppManager {
        return new class($enabled) implements IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null) { return $this->enabled && $appId === 'flz_dpa'; }
        };
    };
    $container = static function (mixed $provider): IServerContainer {
        return new class($provider) implements IServerContainer {
            public function __construct(private mixed $provider) {}
            public function get(string $class) {
                if ($this->provider instanceof \Throwable) throw $this->provider;
                if ($class !== DpaCapacityProvider::class) throw new RuntimeException('Unbekannte Klasse: ' . $class);
                return $this->provider;
            }
        };
    };

    $hoursSecurity = ['type' => 'hours', 'hours_hundredths' => 12345, 'gross_cents' => null, 'capacity_hundredths' => 12345];
    $grossSecurity = ['type' => 'gross', 'hours_hundredths' => null, 'gross_cents' => 450000, 'capacity_hundredths' => 8000];
    $payload = static fn (array $cases): array => ['contract' => 'dpa-case-capacity', 'version' => '1.0', 'cases' => $cases];
    $caseA = ['case_id' => 7, 'employee_uid' => 'alice', 'employee_group' => 'assistenten-demo', 'status' => 'active', 'd_marked' => true, 'security' => $hoursSecurity, 'capacity_hundredths' => 12345];
    $caseB = ['case_id' => 9, 'employee_uid' => 'alice', 'employee_group' => 'assistenten-demo', 'status' => 'paused', 'd_marked' => true, 'security' => $grossSecurity, 'capacity_hundredths' => 8000];
    $caseForeign = ['case_id' => 11, 'employee_uid' => 'mallory', 'employee_group' => 'assistenten-demo', 'status' => 'active', 'd_marked' => true, 'security' => $hoursSecurity, 'capacity_hundredths' => 12345];

    // Allow: aktivierte App, unterstützte Version, sauberer Payload — nur eigene Fälle, normalisiert.
    $service = new DpaCapacityService($appManager(true), $container(new DpaCapacityProvider($payload([$caseA, $caseB, $caseForeign]))));
    $records = $service->recordsForUid('alice');
    $assertSame(2, count($records), 'Nur eigene DPA-Datensätze dürfen geliefert werden.');
    $assertSame(
        ['case_id' => 7, 'employee_group' => 'assistenten-demo', 'status' => 'active', 'security' => $hoursSecurity, 'capacity_hundredths' => 12345],
        $records[0],
        'Der Datensatz muss dem Vertragsformat entsprechen.',
    );
    $highlight = $service->highlightForUid('alice');
    $assertSame(20345, $highlight['capacity_hundredths_total'] ?? null, 'Die Gesamtkapazität muss aufsummiert werden.');
    $assertSame(2, count($highlight['cases'] ?? []), 'Die Hervorhebung muss alle eigenen Fälle enthalten.');
    $assertSame(null, $service->highlightForUid('nobody'), 'Ohne eigene Fälle muss die Hervorhebung null sein.');
    // mallory hat zwar einen Fall im Payload, aber recordsForUid filtert auf die eigene UID.
    $assertSame([$caseForeign['case_id']], array_map(static fn(array $r): int => $r['case_id'], $service->recordsForUid('mallory')), 'Fremde UIDs dürfen nur deren eigene Datensätze erhalten.');

    // Fail-closed: App deaktiviert.
    $off = new DpaCapacityService($appManager(false), $container(new DpaCapacityProvider($payload([$caseA]))));
    $assertSame([], $off->recordsForUid('alice'), 'Ohne aktivierte flz_dpa-App muss das Ergebnis leer sein.');
    // Fail-closed: Vertragsklasse nicht ladbar (simuliert über unbekannte Klassennamen).
    $missing = new DpaCapacityService($appManager(true), $container(new DpaCapacityProvider($payload([$caseA]))), 'OCA\\FlzDpa\\PublicApi\\V1\\Missing', 'OCA\\FlzDpa\\PublicApi\\V1\\MissingContract');
    $assertSame([], $missing->recordsForUid('alice'), 'Ohne ladbare Vertragsklassen muss das Ergebnis leer sein.');
    // Fail-closed: Provider wirft.
    $broken = new DpaCapacityService($appManager(true), $container(new RuntimeException('kaputt')));
    $assertSame([], $broken->recordsForUid('alice'), 'Provider-Fehler müssen fail-closed leer liefern.');
    // Fail-closed: unsauberes Payload (falsche Vertragskennung, fehlende Felder).
    $wrongContract = new DpaCapacityService($appManager(true), $container(new DpaCapacityProvider(['contract' => 'other', 'version' => '1.0', 'cases' => []])));
    $assertSame([], $wrongContract->recordsForUid('alice'), 'Falsche Vertragskennung muss fail-closed leer liefern.');
    $malformed = new DpaCapacityService($appManager(true), $container(new DpaCapacityProvider($payload([['case_id' => '7', 'employee_uid' => 'alice']]))));
    $assertSame([], $malformed->recordsForUid('alice'), 'Unsaubere Datensätze dürfen nicht geliefert werden.');
    // Leere UID.
    $assertSame([], $service->recordsForUid(''), 'Leere UID darf keine Datensätze liefern.');
    $assertSame([], $service->recordsForUid('  '), 'Leerzeichen-UID darf keine Datensätze liefern.');

    echo "DpaCapacityServiceTest: OK\n";
}

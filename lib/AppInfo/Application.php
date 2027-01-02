<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\AppInfo;

use OCA\FlzKapazitaet\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzKapazitaet\Listener\CapacityQueryListener;
use OCA\FlzKapazitaet\Listener\DemoContentStateChangedListener;
use OCA\FlzKapazitaet\Listener\StandaloneNavigationListener;
use OCA\FlzKapazitaet\Service\KapazitaetDemoPackService;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
use OCA\FlzKapazitaet\Privacy\KapazitaetPrivacySource;
use OCA\FlzKapazitaet\Privacy\KapazitaetProviderListener;
use OCA\FlzKapazitaet\Privacy\NextcloudKapazitaetPrivacySource;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Repository\DbCapacityStore;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzKapazitaet\Permission\KapazitaetPermissionChangeHandlerListener;
use OCA\FlzKapazitaet\Permission\KapazitaetPermissionProviderListener;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\App\IAppManager;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OC\CapabilitiesManager;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

final class Application extends App implements IBootstrap
{
    public const APP_ID = 'flz_kapazitaet';

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzKapazitaet\Capability\ProductFamilyCapability::class);
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, KapazitaetPermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, KapazitaetPermissionChangeHandlerListener::class);
        $context->registerServiceAlias(CapacityStore::class, DbCapacityStore::class);
        $context->registerService(\OCA\FlzKapazitaet\Service\PlannedLoadService::class, static function ($c): \OCA\FlzKapazitaet\Service\PlannedLoadService {
            return new \OCA\FlzKapazitaet\Service\PlannedLoadService($c->get(\OCP\EventDispatcher\IEventDispatcher::class), $c->get(\OCP\IConfig::class));
        });
        $context->registerService(\OCA\FlzKapazitaet\Service\DpaCapacityService::class, static function ($c): \OCA\FlzKapazitaet\Service\DpaCapacityService {
            return new \OCA\FlzKapazitaet\Service\DpaCapacityService($c->get(IAppManager::class), $c->get(\OCP\IServerContainer::class), $c->get(\OCA\FlzKapazitaet\Service\PlannedLoadService::class));
        });
        $context->registerServiceAlias(KapazitaetPrivacySource::class, NextcloudKapazitaetPrivacySource::class);
        $context->registerEventListener(CapacityQueryEvent::class, CapacityQueryListener::class);
        // Demo-Content-Vertrag V1 (DC-01): eigenes Pack + Listener für das gemeinsame State-Event
        $context->registerServiceAlias(DemoContentPackInterface::class, KapazitaetDemoPackService::class);
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        // Standalone-Navigation konsumiert das zentrale SuiteNavigation-Modul aus
        // flz_shared 0.5.0 (Vendor-Bundle); der orgsuite-SuiteMenuCapability-Vertrag
        // wird ausschliesslich ueber die oeffentliche OCP-Capabilities-API gelesen.
        $context->registerService(StandaloneNavigationListener::class, static function ($c): StandaloneNavigationListener {
            try {
                $capabilities = $c->get(CapabilitiesManager::class);
            } catch (Throwable) {
                // Kein aufloesbarer CapabilitiesManager: Listener faellt auf leere Capabilities zurueck.
                $capabilities = null;
            }
            return new StandaloneNavigationListener(
                $c->get(IUserSession::class),
                $c->get(IAppManager::class),
                $c->get(INavigationManager::class),
                $capabilities,
                $c->get(IURLGenerator::class),
                $c->get(IL10N::class),
            );
        });
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, KapazitaetProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, KapazitaetProviderListener::class);
        $context->registerEventListener(RegisterRetentionProvidersEvent::class, KapazitaetProviderListener::class);
    }

    public function boot(\OCP\AppFramework\Bootstrap\IBootContext $context): void
    {
    }
}

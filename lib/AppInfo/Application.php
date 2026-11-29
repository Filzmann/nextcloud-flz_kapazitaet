<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\AppInfo;

use OCA\FlzKapazitaet\Listener\CapacityQueryListener;
use OCA\FlzKapazitaet\Listener\StandaloneNavigationListener;
use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
use OCA\FlzKapazitaet\Privacy\KapazitaetPrivacySource;
use OCA\FlzKapazitaet\Privacy\KapazitaetProviderListener;
use OCA\FlzKapazitaet\Privacy\NextcloudKapazitaetPrivacySource;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Repository\DbCapacityStore;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzKapazitaet\Permission\KapazitaetPermissionProviderListener;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

final class Application extends App implements IBootstrap
{
    public const APP_ID = 'flz_kapazitaet';

    public function __construct(array $urlParams = [])
    {
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, KapazitaetPermissionProviderListener::class);
        $context->registerServiceAlias(CapacityStore::class, DbCapacityStore::class);
        $context->registerServiceAlias(KapazitaetPrivacySource::class, NextcloudKapazitaetPrivacySource::class);
        $context->registerEventListener(CapacityQueryEvent::class, CapacityQueryListener::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, KapazitaetProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, KapazitaetProviderListener::class);
        $context->registerEventListener(RegisterRetentionProvidersEvent::class, KapazitaetProviderListener::class);
    }

    public function boot(\OCP\AppFramework\Bootstrap\IBootContext $context): void
    {
    }
}

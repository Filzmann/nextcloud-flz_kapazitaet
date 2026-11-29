<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

final class KapazitaetPermissionProviderListener implements IEventListener
{
    public function __construct(private KapazitaetPermissionProvider $provider)
    {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof RegisterPermissionProvidersEvent)
        {
            $event->register($this->provider);
        }
    }
}

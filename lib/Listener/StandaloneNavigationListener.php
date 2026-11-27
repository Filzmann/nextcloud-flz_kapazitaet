<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Listener;

use OCP\App\IAppManager;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\INavigationManager;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Standalone-Menüeintrag ohne LocalBase (neue Apps dürfen LocalBase nicht nutzen,
 * Umstellung auf flz_shared/flz_organization): bewusst lokaler, OCP-only Listener.
 * Registriert „Kapazität" nur, solange OrgSuite für das Konto nicht aktiv ist —
 * mit aktiver OrgSuite erscheint die App im FLZ-Suite-Bereich (SuiteTargetCatalog).
 * Navigation erteilt keine Rechte.
 *
 * @template-implements IEventListener<LoadAdditionalEntriesEvent>
 */
final class StandaloneNavigationListener implements IEventListener {
    public const ORDER = 87;

    public function __construct(
        private IUserSession $userSession,
        private IAppManager $appManager,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {}

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalEntriesEvent) {
            return;
        }

        $user = $this->userSession->getUser();
        if ($user === null || $this->appManager->isEnabledForUser('orgsuite', $user)) {
            return;
        }

        $this->navigation->add(fn(): array => [
            'id' => 'flz_kapazitaet',
            'type' => INavigationManager::TYPE_APPS,
            'app' => 'flz_kapazitaet',
            'href' => $this->url->linkToRoute('flz_kapazitaet.page.index'),
            'icon' => $this->url->imagePath('flz_kapazitaet', 'app.svg'),
            'name' => $this->l10n->t('Kapazität'),
            'order' => self::ORDER,
        ]);
    }
}

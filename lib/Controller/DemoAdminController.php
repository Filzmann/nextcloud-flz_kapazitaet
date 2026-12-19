<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Controller;

use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Startet den Kapazitaet-Demo-Pack (DC-01) ausschließlich mit serverseitigem
 * Admin-Check und CSRF-Schutz (die POST-Routen tragen bewusst keine CSRF-Ausnahme).
 * Die Admin-Prüfung erfolgt hier bewusst zusätzlich zur Framework-Regel, weil die
 * Routen mit NoAdminRequired für den Settings-Kontext erreichbar bleiben.
 */
final class DemoAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private DemoContentPackInterface $demoPack,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
    ) { parent::__construct(Application::APP_ID, $request); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired]
    public function install(mixed $confirmed = false): JSONResponse {
        if (!$this->isAdmin()) return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        if ($confirmed !== true) return new JSONResponse(['error' => $this->t('Die Installation muss ausdrücklich bestätigt werden.')], Http::STATUS_BAD_REQUEST);
        try {
            return new JSONResponse(['result' => $this->demoPack->install()]);
        } catch (\Throwable $error) {
            $this->logger->error('Kapazitaet-Demo-Pack konnte nicht installiert werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t('Demo-Daten konnten nicht installiert werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    #[NoAdminRequired]
    public function cleanup(mixed $confirmed = false): JSONResponse {
        if (!$this->isAdmin()) return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        if ($confirmed !== true) return new JSONResponse(['error' => $this->t('Die Bereinigung muss ausdrücklich bestätigt werden.')], Http::STATUS_BAD_REQUEST);
        try {
            return new JSONResponse(['result' => $this->demoPack->cleanup()]);
        } catch (\Throwable $error) {
            $this->logger->error('Kapazitaet-Demo-Pack konnte nicht bereinigt werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t('Demo-Daten konnten nicht entfernt werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }
}

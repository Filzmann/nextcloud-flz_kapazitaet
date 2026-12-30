<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Controller;

use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

final class AdminSettingsController extends Controller {
    public function __construct(
        IRequest $request,
        private AccessService $access,
        private RetentionSettingsService $retention,
        private LoggerInterface $logger,
        private IL10N $l10n,
    ) { parent::__construct(Application::APP_ID, $request); }

    #[NoAdminRequired, NoCSRFRequired]
    public function state(): DataResponse {
        return $this->respond(function (): array {
            $this->assertAdmin();
            return ['officeGroups' => $this->access->officeGroups(), 'officeDeleteGroups' => $this->access->officeDeleteGroups(), 'retentionDays' => $this->retention->days(), 'isDpo' => $this->retention->isDpo()];
        });
    }

    #[NoAdminRequired]
    public function saveOfficeGroups(string $groups): DataResponse {
        return $this->respond(function () use ($groups): array {
            $this->assertAdmin();
            return ['officeGroups' => $this->access->saveOfficeGroups($groups)];
        });
    }

    #[NoAdminRequired]
    public function saveOfficeDeleteGroups(string $groups): DataResponse {
        return $this->respond(function () use ($groups): array {
            $this->assertAdmin();
            return ['officeDeleteGroups' => $this->access->saveOfficeDeleteGroups($groups)];
        });
    }

    private function assertAdmin(): void {
        if (!$this->access->isAdmin()) throw new \DomainException($this->l10n->t('Nur Nextcloud-Admins dürfen diese Einstellungen sehen oder ändern.'));
    }

    private function respond(callable $callback): DataResponse {
        try {
            return new DataResponse(['ok' => true] + $callback());
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['ok' => false, 'error' => $e->getMessage()], 400);
        } catch (\DomainException $e) {
            return new DataResponse(['ok' => false, 'error' => $e->getMessage()], 403);
        } catch (\Throwable $e) {
            $this->logger->error('flz_kapazitaet settings request failed: ' . $e->getMessage(), ['app' => Application::APP_ID, 'exception' => $e]);
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t('Einstellungen sind vorübergehend nicht verfügbar.')], 503);
        }
    }
}

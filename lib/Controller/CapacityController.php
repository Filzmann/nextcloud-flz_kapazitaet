<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Controller;

use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Domain\CapacityWorkflow;
use OCA\FlzKapazitaet\Repository\CapacityStore;
use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzKapazitaet\Service\AssistantContextService;
use OCA\FlzKapazitaet\Service\DpaCapacityService;
use OCA\FlzKapazitaet\Service\RetentionSettingsService;
use OCA\FlzKapazitaet\Service\UserSearchService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use Psr\Log\LoggerInterface;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserManager;

final class CapacityController extends Controller
{
    public function __construct(
        IRequest $request,
        private AccessService $access,
        private CapacityStore $store,
        private CapacityWorkflow $workflow,
        private IConfig $systemConfig,
        private IUserManager $userManager,
        private UserSearchService $userSearch,
        private AssistantContextService $context,
        private DpaCapacityService $dpaCapacity,
        private RetentionSettingsService $retention,
        private LoggerInterface $logger,
        private IL10N $l10n,
    )
    {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function state(): DataResponse
    {
        return $this->respond(function (): array {
            $uid = $this->access->currentUid();
            $office = $this->access->isOffice();
            $rows = $office ? $this->store->listAll() : $this->store->listForUids([$uid]);
            $capacities = array_map(static fn(array $row): array => [
                'id' => (int)$row['id'],
                'uid' => (string)$row['assistant_uid'],
                'day' => (string)$row['day'],
                'restriction' => (string)$row['restriction'],
                'note' => $row['note'] === null ? null : (string)$row['note'],
                'mine' => (string)$row['assistant_uid'] === $uid,
            ], $rows);
            $uids = array_values(array_unique(array_map(static fn(array $row): string => (string)$row['assistant_uid'], $rows)));
            sort($uids);
            $assistants = array_map(fn(string $assistantUid): array => [
                'uid' => $assistantUid,
                'name' => $this->userManager->get($assistantUid)?->getDisplayName() ?? $assistantUid,
            ], $uids);
            return ['uid' => $uid, 'office' => $office, 'officeDelete' => $this->access->isOfficeDelete(), 'timezone' => $this->timezone(), 'assistants' => $assistants, 'capacities' => $capacities, 'dpa' => $this->dpaCapacity->highlightForUid($uid)];
        });
    }

    #[NoAdminRequired]
    public function create(string $assistantUid, string $day, string $restriction = '', string $note = ''): DataResponse
    {
        return $this->respond(function () use ($assistantUid, $day, $restriction, $note): array {
            $this->access->assertCanWrite($assistantUid);
            $this->assertUserExists($assistantUid);
            return ['capacity' => $this->workflow->create($assistantUid, $day, $restriction, $note, $this->access->currentUid())];
        });
    }

    #[NoAdminRequired]
    public function createBulk(string $capacitiesJson): DataResponse
    {
        return $this->respond(function () use ($capacitiesJson): array {
            $entries = json_decode($capacitiesJson, true);
            if (!is_array($entries) || !array_is_list($entries)) throw new \InvalidArgumentException('Die Kapazitäten müssen als Liste übermittelt werden.');
            foreach ($entries as $entry) {
                if (!is_array($entry)) throw new \InvalidArgumentException('Jeder Kapazitätseintrag muss ein Objekt sein.');
                $entryUid = (string)($entry['uid'] ?? '');
                $this->access->assertCanWrite($entryUid);
                $this->assertUserExists($entryUid);
            }
            return ['capacities' => $this->workflow->createBulk($entries, $this->access->currentUid())];
        });
    }

    #[NoAdminRequired]
    public function setRetention(int $days): DataResponse
    {
        return $this->respond(function () use ($days): array {
            // Nur Datenschutzbeauftragte (native Gruppe), serverseitig geprüft
            return ['days' => $this->retention->save($days)];
        });
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function users(string $q = ''): DataResponse
    {
        return $this->respond(function () use ($q): array {
            // Deny by default: nur Büros dürfen beliebige Nutzer suchen (UserSearchService)
            $result = $this->userSearch->search($q);
            return [
                'users' => $result['users'],
                'truncated' => $result['truncated'],
                // Kontext-Hinweise (Einstiegsdatum/DPA/Team) über öffentlichen V1-Event, fail-closed leer
                'hints' => $this->context->hintsFor(array_column($result['users'], 'uid')),
            ];
        });
    }

    #[NoAdminRequired]
    public function delete(int $id): DataResponse
    {
        return $this->respond(function () use ($id): array {
            $this->workflow->delete($id, $this->access->currentUid(), $this->access->isOfficeDelete());
            return ['deleted' => $id];
        });
    }

    private function assertUserExists(string $assistantUid): void
    {
        if (!$this->userManager->userExists($assistantUid)) throw new \InvalidArgumentException('Unbekannte Assistenz-UID.');
    }

    private function timezone(): string
    {
        $tz = $this->systemConfig->getSystemValueString('timezone', 'UTC');
        return $tz === '' ? 'UTC' : $tz;
    }

    /**
     * Export „Meine Kapazitätsmeldungen" (Art. 20 DSGVO / EU Data Act): nur eigene
     * Einträge der angemeldeten UID als JSON-Download (CSV entfernt, KAP-24).
     */
    #[NoAdminRequired, NoCSRFRequired]
    public function export(string $format): DataDownloadResponse|DataResponse
    {
        try {
            $uid = $this->access->currentUid();
        } catch (\DomainException) {
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t('Nicht angemeldet.')], 403);
        }

        try {
            $export = $this->workflow->export($uid, $format);

            return new DataDownloadResponse($export['content'], $export['filename'], $export['content_type']);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t($e->getMessage())], 400);
        } catch (\Throwable $e) {
            $this->logger->error('flz_kapazitaet export failed: ' . $e->getMessage(), ['app' => Application::APP_ID, 'exception' => $e]);

            return new DataResponse(['ok' => false, 'error' => $this->l10n->t('Der Export konnte nicht erstellt werden.')], 503);
        }
    }

    private function respond(callable $callback): DataResponse
    {
        try {
            return new DataResponse(['ok' => true] + $callback());
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t($e->getMessage())], 400);
        } catch (\DomainException $e) {
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t($e->getMessage())], 403);
        } catch (\Throwable $e) {
            $this->logger->error('flz_kapazitaet request failed: ' . $e->getMessage(), ['app' => Application::APP_ID, 'exception' => $e]);
            return new DataResponse(['ok' => false, 'error' => $this->l10n->t('Kapazitätsmeldungen sind vorübergehend nicht verfügbar.')], 503);
        }
    }
}

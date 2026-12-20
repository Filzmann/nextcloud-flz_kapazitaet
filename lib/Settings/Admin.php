<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Settings;

use OCA\FlzKapazitaet\AppInfo\Application;
use OCA\FlzKapazitaet\Service\AccessService;
use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\Settings\ISettings;

final class Admin implements ISettings {
    public function __construct(
        private IGroupManager $groupManager,
        private AccessService $access,
        private ?DemoContentPackInterface $demoPack = null,
    ) {}

    public function getForm(): TemplateResponse {
        return new TemplateResponse(Application::APP_ID, 'admin', [
            'groupOptions' => $this->groupOptions($this->access->officeGroups()),
            'demoActive' => $this->demoPack?->isActive() ?? false,
        ], 'blank');
    }

    /**
     * Alle Nextcloud-Gruppen als Combobox-Optionen; gespeicherte, aber nicht mehr
     * existierende Gruppen bleiben als deaktivierte Option sichtbar.
     * @param list<string> $configured
     * @return list<array{groupId:string,label:string,exists:bool}>
     */
    private function groupOptions(array $configured): array {
        $options = [];
        foreach ($this->groupManager->search('', 500, 0) as $group) {
            $gid = (string)$group->getGID();
            $options[$gid] = ['groupId' => $gid, 'label' => $gid, 'exists' => true];
        }
        ksort($options);
        foreach ($configured as $gid) {
            if ($gid !== '' && !isset($options[$gid])) {
                $options[$gid] = ['groupId' => $gid, 'label' => $gid, 'exists' => false];
            }
        }
        return array_values($options);
    }

    public function getSection(): string { return Application::APP_ID; }
    public function getPriority(): int { return 40; }
}

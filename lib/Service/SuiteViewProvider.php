<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Service;

use OCP\IL10N;
use OCP\IUser;

/** Nur Berechtigungen und statische UI-Texte für die OrgSuite-Vorschau. */
final class SuiteViewProvider
{
    public function __construct(
        private AccessService $access,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function __invoke(IUser $target, bool $includeControls): array
    {
        $sections = [];
        if ($includeControls)
        {
            $controls = [$this->l10n->t('Neue Kapazität')];
            if ($this->access->isOfficeFor($target))
            {
                $controls[] = $this->l10n->t('Assistenz suchen …');
            }
            $sections[] = ['label' => $this->l10n->t('Monatsübersicht'), 'controls' => $controls];
        }
        return ['visible' => true, 'sections' => $sections, 'complete' => false];
    }
}

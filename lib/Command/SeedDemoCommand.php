<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Command;

use OCA\FlzKapazitaet\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Stellt den sicheren Kapazitaet-Demo-Pack (DC-01) für automatisierte Staging-Setups per occ bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private DemoContentPackInterface $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void {
        $this->setName('flz_kapazitaet:demo:seed')
            ->setDescription($this->t('Erzeugt synthetische Demo-Kapazitäten samt Demokonto flz-demo-kapazitaet-1.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln('<info>' . (string)$result['created'] . ' ' . $this->t('synthetische Demo-Kapazitäten wurden angelegt.') . '</info>');
        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Command;

use NotoriusVision\Tempora\Typo3Host;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Tempora\Web\Kit;

/** Solo hace falta con una caché de página entera delante de TYPO3. Se puede poner en el planificador. */
final class RefreshCommand extends Command
{
    public function __construct(private readonly Typo3Host $host)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->host->start(false);
        Kit::refresh();

        return Command::SUCCESS;
    }
}

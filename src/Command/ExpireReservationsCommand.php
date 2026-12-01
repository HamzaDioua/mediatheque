<?php

namespace App\Command;

use App\Service\ReservationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:reservations:expire', description: 'Fait expirer les réservations arrivées à échéance.')]
final class ExpireReservationsCommand extends Command
{
    public function __construct(private readonly ReservationService $reservations)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->reservations->expireOverdue();
        $output->writeln(sprintf('Réservations expirées : %d', $count));

        return Command::SUCCESS;
    }
}

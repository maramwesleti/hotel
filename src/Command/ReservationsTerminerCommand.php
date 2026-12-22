<?php

namespace App\Command;

use App\Enum\StatutReservation;
use Doctrine\DBAL\Types\Types;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:reservations:terminer', description: 'Passe en Terminée les réservations confirmées dont le départ est passé')]
class AppReservationsTerminerCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $nb = $this->em->createQueryBuilder()
            ->update('App\Entity\Reservation', 'r')
            ->set('r.statut', ':termine')
            ->where('r.statut = :confirmee')
            ->andWhere('r.dateDepart < :aujourdhui')
            ->setParameter('termine', StatutReservation::TERMINEE->value)
            ->setParameter('confirmee', StatutReservation::CONFIRMEE->value)
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
            ->getQuery()
            ->execute();

 $io->success($nb . ' réservation(s) passée(s) en Terminée.');

        return Command::SUCCESS;
    }
}

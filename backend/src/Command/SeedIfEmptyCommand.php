<?php

namespace App\Command;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Charge les données de démonstration UNIQUEMENT si la base est vide.
 * Utilisé au démarrage du conteneur de production (Railway) : ainsi un
 * redémarrage ne remet jamais à zéro les emprunts créés pendant la démo.
 */
#[AsCommand(name: 'app:seed-if-empty', description: 'Charge les fixtures si la base est vide')]
class SeedIfEmptyCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $nbComptes = $this->entityManager->getRepository(User::class)->count([]);

        if ($nbComptes > 0) {
            $io->success(sprintf('Base déjà initialisée (%d comptes) — fixtures ignorées.', $nbComptes));

            return Command::SUCCESS;
        }

        (new AppFixtures())->load($this->entityManager);
        $this->entityManager->flush();

        $io->success('Base vide : données de démonstration chargées.');

        return Command::SUCCESS;
    }
}

<?php

namespace App\Command;

use App\Entity\UserStatistic;
use App\Repository\UserRepository;
use App\Repository\UserStatisticRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name       : 'UserStatisticCommand',
    description: 'Update user statistics',
    aliases    : ['statistic:user']
)]
class UserStatisticCommand extends Command
{
    public const int MINUTES_PER_DAY = 1440;

    public function __construct(
        private readonly EntityManagerInterface $entityManager, private readonly UserRepository $userRepository,
        private readonly UserStatisticRepository $userStatisticRepository,
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * À lancer au début de chaque heure : enregistre l'heure qui vient de s'écouler, puis le jour, le mois et l'année quand ils se terminent.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(['Update user statistics...']);

        $period = new \DateTime('- 1 hour');

        $this->saveStatistic($period->format('Y'), $period->format('m'), $period->format('d'), $period->format('H'), 60);

        if ('23' === $period->format('H')) { // Dernière heure de la journée
            $this->saveStatistic($period->format('Y'), $period->format('m'), $period->format('d'), null, self::MINUTES_PER_DAY);

            if ($period->format('d') === $period->format('t')) { // Dernier jour du mois
                $this->saveStatistic($period->format('Y'), $period->format('m'), null, null, (int) $period->format('t') * self::MINUTES_PER_DAY);

                if ('12' === $period->format('m')) { // Dernier mois de l'année
                    $this->saveStatistic($period->format('Y'), null, null, null, (365 + (int) $period->format('L')) * self::MINUTES_PER_DAY);
                }
            }
        }

        $this->entityManager->flush();

        $output->writeln(['Update user statistics finished']);

        return Command::SUCCESS;
    }

    private function saveStatistic(string $year, ?string $month, ?string $day, ?string $hour, int $minutes): void
    {
        $criteria = ['year' => $year, 'month' => $month, 'day' => $day, 'hour' => $hour];

        if (!($userStatistic = $this->userStatisticRepository->findOneBy($criteria)) instanceof UserStatistic) {
            $userStatistic = new UserStatistic()->setYear($year)->setMonth($month)->setDay($day)->setHour($hour);
        }

        $userStatistic->setNumberUsers($this->userRepository->getUsersOnline($minutes)[1]);

        $this->entityManager->persist($userStatistic);
    }
}

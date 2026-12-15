<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\LoginErrorRepository;
use App\Repository\LoginSuccessRepository;
use DateMalformedStringException;
use DateTime;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name       : 'RemoveOldLoginsCommand',
    description: 'Remove failed and successful logins older than the retention period',
    aliases    : ['logins:remove-old']
)]
class RemoveOldLoginsCommand extends Command
{
    const string RETENTION = '1 year';

    public function __construct(private readonly LoginErrorRepository $loginErrorRepository, private readonly LoginSuccessRepository $loginSuccessRepository)
    {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DateMalformedStringException|DoctrineDBALException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = new DateTime('- ' . self::RETENTION)->format('Y-m-d H:i:s');

        foreach (['login_error' => $this->loginErrorRepository, 'login_success' => $this->loginSuccessRepository] as $table => $repository) {
            $output->writeln([$repository->deleteOlderThan($limit) . ' row(s) removed from ' . $table]);
        }

        return Command::SUCCESS;
    }
}

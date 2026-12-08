<?php

namespace App\Helper;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Ifsnop\Mysqldump\Mysqldump;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

readonly class BackupHelper
{
    public const string DATE_FORMAT = 'Y-m-d_H-i-s';

    public const array RETENTION = ['hourly' => '-48 hours', 'daily' => '-7 days'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Autowire(param: 'backup_directory')] private string $directory,
        #[Autowire(param: 'backup_name')] private string $name
    ) {
    }

    /**
     * @return string|null Le fichier ajouté à l'historique, null si la base n'a pas changé depuis la dernière sauvegarde
     * @throws Exception
     */
    public function backup(DateTimeImmutable $now = new DateTimeImmutable()): ?string
    {
        $parameters = $this->entityManager->getConnection()->getParams();
        $dsn        = 'mysql:host=' . $parameters['host'] . ';port=' . ($parameters['port'] ?? 3306) . ';dbname=' . $parameters['dbname'];
        $latest     = $this->getLatestPath();
        $temporary  = $this->getTemporaryPath($latest);

        if (!is_dir($this->getHistoryDirectory()) && !mkdir($this->getHistoryDirectory(), 0777, true) && !is_dir($this->getHistoryDirectory())) {
            throw new RuntimeException('Impossible de créer le dossier "' . $this->getHistoryDirectory() . '"');
        }

        try {
            new Mysqldump($dsn, $parameters['user'], $parameters['password'] ?? '', ['default-character-set' => Mysqldump::UTF8MB4, 'skip-dump-date' => true])
                ->start($temporary);

            if (is_file($latest) && md5_file($latest) === md5_file($temporary) && $this->getHistory() !== []) {
                return null;
            }

            $file = $this->getHistoryDirectory() . '/' . $this->name . '_' . $now->format(self::DATE_FORMAT) . '.sql.gz';
            $this->write($file, (string)gzencode((string)file_get_contents($temporary), 9));

            if (!rename($temporary, $latest)) {
                throw new RuntimeException('Impossible d\'écrire "' . $latest . '"');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        $this->prune($now);

        return $file;
    }

    /**
     * @return string[] Les fichiers de l'historique, du plus ancien au plus récent
     */
    public function getHistory(): array
    {
        $files = glob($this->getHistoryDirectory() . '/' . $this->name . '_*.sql.gz') ? : [];
        sort($files);

        return $files;
    }

    public function getHistoryDirectory(): string
    {
        return $this->directory . '/history';
    }

    public function getLatestPath(): string
    {
        return $this->directory . '/' . $this->name . '.sql';
    }

    /**
     * @return string[] Les fichiers supprimés
     */
    public function prune(DateTimeImmutable $now = new DateTimeImmutable()): array
    {
        $deleted = [];
        $kept    = [];

        foreach (array_reverse($this->getHistory()) as $file) {
            $date = DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, substr(basename($file), strlen($this->name) + 1, 19));

            if (!$date) {
                continue;
            }

            $period = match (true) {
                $date > $now->modify(self::RETENTION['hourly']) => $date->format('Y-m-d H'),
                $date > $now->modify(self::RETENTION['daily']) => $date->format('Y-m-d'),
                default => $date->format('Y-m'),
            };

            if (isset($kept[$period])) {
                unlink($file);
                $deleted[] = $file;
            } else {
                $kept[$period] = true;
            }
        }

        return array_reverse($deleted);
    }

    private function getTemporaryPath(string $path): string
    {
        return $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    }

    private function write(string $path, string $content): void
    {
        $temporary = $this->getTemporaryPath($path);

        if (file_put_contents($temporary, $content) === false || !rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException('Impossible d\'écrire "' . $path . '"');
        }
    }
}

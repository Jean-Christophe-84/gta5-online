<?php

namespace App\Helper;

use App\Entity\BountyTarget;
use App\Repository\BountyTargetRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class BountyTargetHelper
{
    public function __construct(
        private BountyTargetRepository $bountyTargetRepository, private ConfigurationHelper $configurationHelper, private RequestStack $requestStack,
        private Security $security,
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function addMissingUserRows(): void
    {
        $this->bountyTargetRepository->insertMissingUserRows($this->getUserId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $bountyTargetId): void
    {
        $this->bountyTargetRepository->delete($bountyTargetId);
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function getBountyTarget(int $bountyTargetId): array|false
    {
        return $this->bountyTargetRepository->findOneTranslated($bountyTargetId, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function getBountyTargets(array $filter, string $type = ''): array|int
    {
        return $this->bountyTargetRepository->findList($filter, $this->getUserId(), $this->getLocaleId(), $this->configurationHelper->getPerPage(), $type);
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     *
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $bountyTargetId): array
    {
        $warnings = [];

        foreach ($this->bountyTargetRepository->countDeletionWarnings($bountyTargetId) as $key => $count) {
            if ($count) {
                $warnings[] = $this->configurationHelper->getTranslateLocale($key, ['count' => $count]);
            }
        }

        return [
            'blockers' => [],
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('bountyTarget')) {
            return ['search' => '', 'page' => 1, 'order' => ['bounty_target-name' => 'ASC']];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getParameters(array $filter): array
    {
        return [
            'bountyTargets' => $this->getBountyTargets($filter),
            'filter' => $filter,
            'summary' => $this->security->isGranted(BountyTarget::PERMISSION_BOUNTY_TARGET_DONE) ? $this->getBountyTargets($filter, 'summary') : null,
            'totalNames' => $this->getTotalNames(),
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->getBountyTargets($this->getFilter($defaultFilter), 'count'));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateDone(int $bountyTargetId, bool $done): void
    {
        $this->bountyTargetRepository->updateDone($bountyTargetId, $this->getUserId(), $done);
    }

    private function getLocaleId(): int
    {
        return $this->configurationHelper->getUser()->getLocale()->id;
    }

    private function getUserId(): int
    {
        return $this->configurationHelper->getUser()->id;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    private function keepPageInRange(array $filter): array
    {
        if ($filter['page'] > 1 && $this->getBountyTargets($filter, 'count') <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('bountyTarget', $filter);
        }

        return $filter;
    }
}

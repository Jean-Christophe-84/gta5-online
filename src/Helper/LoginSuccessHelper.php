<?php

namespace App\Helper;

use App\Repository\LoginSuccessRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class LoginSuccessHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private LoginSuccessRepository $loginSuccessRepository, private RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countLoginSuccesses(array $filter): int
    {
        return $this->loginSuccessRepository->countList($filter);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('loginSuccess')) {
            return ['search' => '', 'page' => 1, 'order' => ['login_success-date' => 'DESC']];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getLoginSuccesses(array $filter): array
    {
        return $this->loginSuccessRepository->findList($filter, $this->configurationHelper->getPerPage());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countLoginSuccesses($this->getFilter($defaultFilter)));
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
        if ($filter['page'] > 1 && $this->countLoginSuccesses($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('loginSuccess', $filter);
        }

        return $filter;
    }
}

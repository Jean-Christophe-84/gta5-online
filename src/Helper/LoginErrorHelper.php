<?php

namespace App\Helper;

use App\Repository\LoginErrorRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class LoginErrorHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private LoginErrorRepository $loginErrorRepository, private RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countLoginErrors(array $filter): int
    {
        return $this->loginErrorRepository->countList($filter);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('loginError')) {
            return ['search' => '', 'page' => 1, 'order' => ['login_error-date' => 'DESC']];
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
    public function getLoginErrors(array $filter): array
    {
        return $this->loginErrorRepository->findList($filter, $this->configurationHelper->getPerPage());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countLoginErrors($this->getFilter($defaultFilter)));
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
        if ($filter['page'] > 1 && $this->countLoginErrors($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('loginError', $filter);
        }

        return $filter;
    }
}

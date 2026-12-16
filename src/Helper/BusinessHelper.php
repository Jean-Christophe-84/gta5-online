<?php

namespace App\Helper;

use App\Repository\BusinessRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class BusinessHelper
{
    public function __construct(
        private BusinessRepository $businessRepository, private ConfigurationHelper $configurationHelper, private RequestStack $requestStack,
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $businessId): void
    {
        $this->businessRepository->delete($businessId);
    }

    /**
     * @return array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function getBusiness(int $businessId): array|int
    {
        return $this->businessRepository->findOneTranslated($businessId, $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function getBusinesses(array $filter, bool $count = false): array|int
    {
        return $this->businessRepository->findList($filter, $this->getLocaleId(), $this->configurationHelper->getPerPage(), $count);
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     *
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $businessId): array
    {
        return ['blockers' => $this->businessRepository->findDeletionBlockers($businessId, $this->getLocaleId()), 'warnings' => []];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('business')) {
            return ['titleUpdateId' => 0, 'propertyTypeId' => 0, 'search' => '', 'page' => 1, 'order' => ['business_locale-name' => 'ASC']];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|int
     *
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyTypeIds(array $filter): array|int
    {
        return $this->businessRepository->findFilterPropertyTypeIds($filter, $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|int
     *
     * @throws DoctrineDBALException
     */
    public function getFilterTitleUpdateIds(array $filter): array|int
    {
        return $this->businessRepository->findFilterTitleUpdateIds($filter, $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->getBusinesses($this->getFilter($defaultFilter), true));
    }

    private function getLocaleId(): int
    {
        return $this->configurationHelper->getUser()->getLocale()->id;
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
        if ($filter['page'] > 1 && $this->getBusinesses($filter, true) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('business', $filter);
        }

        return $filter;
    }
}

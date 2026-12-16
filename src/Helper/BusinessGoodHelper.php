<?php

namespace App\Helper;

use App\Repository\BusinessGoodRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class BusinessGoodHelper
{
    public function __construct(
        private BusinessGoodRepository $businessGoodRepository, private ConfigurationHelper $configurationHelper, private RequestStack $requestStack,
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $businessGoodId): void
    {
        $this->businessGoodRepository->delete($businessGoodId);
    }

    /**
     * @return array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function getBusinessGood(int $businessGoodId): array|int
    {
        return $this->businessGoodRepository->findOneTranslated($businessGoodId, $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function getBusinessGoods(array $filter, bool $count = false): array|int
    {
        return $this->businessGoodRepository->findList($filter, $this->getLocaleId(), $this->configurationHelper->getPerPage(), $count);
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     *
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $businessGoodId): array
    {
        return [
            'blockers' => [],
            'warnings' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('businessGood')) {
            return ['search' => '', 'page' => 1, 'order' => ['business_locale-name' => 'ASC']];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->getBusinessGoods($this->getFilter($defaultFilter), true));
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
        if ($filter['page'] > 1 && $this->getBusinessGoods($filter, true) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('businessGood', $filter);
        }

        return $filter;
    }
}

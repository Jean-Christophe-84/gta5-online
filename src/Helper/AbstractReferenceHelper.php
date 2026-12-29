<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\AbstractReferenceRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\String\UnicodeString;

abstract readonly class AbstractReferenceHelper
{
    public function __construct(protected ConfigurationHelper $configurationHelper, protected RequestStack $requestStack)
    {
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countList(array $filter): int
    {
        return $this->getReferenceRepository()->countList($filter, $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $id): void
    {
        $this->getReferenceRepository()->delete($id);
    }

    /**
     * @param array<string, mixed>|false|null $row
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getBodyParameters(array|false|null $row): array
    {
        return [];
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     *
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $id): array
    {
        return ['blockers' => $this->getReferenceRepository()->findDeletionBlockers($id, $this->getLocaleId()), 'warnings' => []];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get($this->getSessionKey())) {
            return [...$this->getFilterFields(), 'search' => '', 'page' => 1, 'order' => $this->getReferenceRepository()->getDefaultOrder()];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function getFilterFields(): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getFilterParameters(array $filter): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getList(array $filter): array
    {
        return $this->getReferenceRepository()->findList($filter, $this->getLocaleId(), $this->configurationHelper->getPerPage());
    }

    public function getName(): string
    {
        return $this->getReferenceRepository()->getTable();
    }

    public function getNameSortKey(): string
    {
        return $this->getReferenceRepository()->getNameSortKey();
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function getOne(int $id): array|false
    {
        return $this->getReferenceRepository()->findOne($id, $this->getLocaleId());
    }

    public function getPermission(): ?string
    {
        return strtoupper($this->getName());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countList($this->getFilter($defaultFilter)));
    }

    /**
     * @return AbstractReferenceRepository<covariant object>
     */
    abstract protected function getReferenceRepository(): AbstractReferenceRepository;

    protected function getLocaleId(): int
    {
        return $this->configurationHelper->getUser()->getLocale()->id;
    }

    private function getSessionKey(): string
    {
        return new UnicodeString($this->getName())->camel()->toString();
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
        if ($filter['page'] > 1 && $this->countList($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set($this->getSessionKey(), $filter);
        }

        return $filter;
    }
}

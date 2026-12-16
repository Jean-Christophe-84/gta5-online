<?php

namespace App\Helper;

use App\Entity\Weapon;
use App\Helper\Traits\ListFilterTrait;
use App\Repository\AbstractListRepository;
use App\Repository\WeaponListRepository;
use App\Repository\WeaponRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class WeaponHelper
{
    use ListFilterTrait;

    private const array FILTER_ORDER = ['weapon_locale-name' => 'ASC'];

    private const string FILTER_SESSION = 'weapon';

    public function __construct(
        private ConfigurationHelper  $configurationHelper, private RequestStack $requestStack, private Security $security,
        private WeaponListRepository $weaponListRepository, private WeaponRepository $weaponRepository
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function addMissingUserRows(): void
    {
        $this->weaponRepository->insertMissingUserRows($this->getUserId());
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countWeapons(array $filter): int
    {
        return $this->weaponListRepository->countList($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $weaponId): void
    {
        $path = $this->weaponRepository->findPath($weaponId);

        $this->weaponRepository->delete($weaponId);

        $this->configurationHelper->removeUpload('weapon', $path);
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $weaponId): array
    {
        $warnings = [];

        foreach ($this->weaponRepository->countDeletionWarnings($weaponId) as $key => $count) {
            if ($count) {
                $warnings[] = $this->configurationHelper->getTranslateLocale($key, ['count' => $count]);
            }
        }

        return ['blockers' => $this->weaponRepository->findDeletionBlockers($weaponId, $this->getLocaleId()), 'warnings' => $warnings];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getEvolutionLabelWeapon(int $evolution): string
    {
        $filter = match ($evolution) {
            Weapon::FILTER_EVOLUTION_ALL             => 'all',
            Weapon::FILTER_EVOLUTION_YES             => 'yes',
            Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS => 'yes_with_others',
            Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS  => 'no_with_others',
            Weapon::FILTER_EVOLUTION_NO              => 'no',
            default                                  => null,
        };

        if ($filter === null) {
            return '';
        }

        return $this->configurationHelper->mbUcfirst(
            $this->configurationHelper->getTranslateLocale('filter_evolution', ['entity' => 'weapons', 'filter' => $filter])
        );
    }











    /**
     * @throws DoctrineDBALException
     */
    public function getNameAndAverageWeapon(int $weaponId): string
    {
        $weapon = $this->weaponRepository->findNameAndAverage($weaponId, $this->getLocaleId());

        return ($weapon['name'] ?? '') . ' (' . $this->configurationHelper->formatPercent($weapon['average'] ?? 0, 2) . ')';
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getParameters(array $filter): array
    {
        return [
            'filter'     => $filter,
            ...$this->weaponListRepository->findFilters($filter, $this->getUserId(), $this->getLocaleId()),
            'summary'    => $this->security->isGranted(Weapon::PERMISSION_WEAPON_OWN) ? $this->getSummary($filter) : null,
            'totalNames' => $this->getTotalNames(),
            'weapons'    => $this->getWeapons($filter)
        ];
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getSummary(array $filter): array
    {
        return $this->weaponListRepository->findSummary($filter, $this->getUserId(), $this->getLocaleId()) ?: [];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countWeapons($this->getFilter($defaultFilter)));
    }

    /**
     * @return list<mixed>
     * @throws DoctrineDBALException
     */
    public function getUrls(): array
    {
        return $this->weaponRepository->findUrls();
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function getWeapon(int $weaponId): array|false
    {
        return $this->configurationHelper->removeExternalData([$this->weaponRepository->findOneTranslated($weaponId, $this->getUserId(), $this->getLocaleId())])[0];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getWeapons(array $filter): array
    {
        return $this->configurationHelper->removeExternalData(
            $this->weaponListRepository->findList($filter, $this->getUserId(), $this->getLocaleId(), $this->configurationHelper->getPerPage())
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getWeaponTwoLabelWeapon(int $weaponTwo): string
    {
        $filter = match ($weaponTwo) {
            Weapon::FILTER_WEAPON_TWO_ALL             => 'all',
            Weapon::FILTER_WEAPON_TWO_YES             => 'yes',
            Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS => 'yes_with_others',
            Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS  => 'no_with_others',
            Weapon::FILTER_WEAPON_TWO_NO              => 'no',
            default                                   => null,
        };

        if ($filter === null) {
            return '';
        }

        return $this->configurationHelper->mbUcfirst(
            $this->configurationHelper->getTranslateLocale('filter_two', ['entity' => 'weapons', 'filter' => $filter])
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function releaseLinkedEvolutions(int $weaponId): void
    {
        $this->weaponRepository->releaseLinkedEvolutions($weaponId, $this->getUserId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $weaponId, bool $owned): void
    {
        $this->weaponRepository->updateOwnership($weaponId, $this->getUserId(), $owned);

        if ($owned) {
            $this->releaseLinkedEvolutions($weaponId);
        }
    }

    /**
     * @return AbstractListRepository<Weapon>
     */
    private function getListRepository(): AbstractListRepository
    {
        return $this->weaponListRepository;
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
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    private function keepPageInRange(array $filter): array
    {
        if ($filter['page'] > 1 && $this->countWeapons($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('weapon', $filter);
        }

        return $filter;
    }
}

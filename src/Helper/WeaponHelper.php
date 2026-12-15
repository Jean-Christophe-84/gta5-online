<?php

namespace App\Helper;

use App\Entity\Weapon;
use App\Repository\WeaponListRepository;
use App\Repository\WeaponRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class WeaponHelper
{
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
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('weapon')) {
            return [
                'weaponManufacturerId'    => 0,
                'titleUpdateId'           => 0,
                'owned'                   => null,
                'weaponClassIds'          => [],
                'weaponAcquisitionIds'    => [],
                'weaponTwo'               => 0,
                'evolution'               => 0,
                'notWeaponClassIds'       => [],
                'notWeaponAcquisitionIds' => [],
                'search'                  => '',
                'page'                    => 1,
                'order'                   => ['weapon_locale-name' => 'ASC']
            ];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function getFilterEvolutions(array $filter, int $evolution): int
    {
        return $this->weaponListRepository->findFilterEvolutions($filter, $evolution, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterNotWeaponAcquisitionIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterNotWeaponAcquisitionIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterNotWeaponClassIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterNotWeaponClassIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterOwneds(array $filter): array
    {
        return $this->weaponListRepository->findFilterOwneds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterTitleUpdateIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterTitleUpdateIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterWeaponAcquisitionIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterWeaponAcquisitionIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterWeaponClassIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterWeaponClassIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterWeaponManufacturerIds(array $filter): array|int
    {
        return $this->weaponListRepository->findFilterWeaponManufacturerIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function getFilterWeaponTwos(array $filter, int $weaponTwo): int
    {
        return $this->weaponListRepository->findFilterWeaponTwos($filter, $weaponTwo, $this->getUserId(), $this->getLocaleId());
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
            'filter'                        => $filter,
            'filterEvolutions'              => [
                ['evolution' => Weapon::FILTER_EVOLUTION_YES, 'numberWeapons' => $this->getFilterEvolutions($filter, Weapon::FILTER_EVOLUTION_YES)],
                [
                    'evolution'     => Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS,
                    'numberWeapons' => $this->getFilterEvolutions($filter, Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS)
                ],
                [
                    'evolution'     => Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS,
                    'numberWeapons' => $this->getFilterEvolutions($filter, Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS)
                ],
                ['evolution' => Weapon::FILTER_EVOLUTION_NO, 'numberWeapons' => $this->getFilterEvolutions($filter, Weapon::FILTER_EVOLUTION_NO)],
            ],
            'filterOwneds'                  => $this->getFilterOwneds($filter),
            'filterNotWeaponAcquisitionIds' => $this->getFilterNotWeaponAcquisitionIds($filter),
            'filterNotWeaponClassIds'       => $this->getFilterNotWeaponClassIds($filter),
            'filterTitleUpdateIds'          => $this->getFilterTitleUpdateIds($filter),
            'filterWeaponAcquisitionIds'    => $this->getFilterWeaponAcquisitionIds($filter),
            'filterWeaponClassIds'          => $this->getFilterWeaponClassIds($filter),
            'filterWeaponManufacturerIds'   => $this->getFilterWeaponManufacturerIds($filter),
            'filterWeaponTwos'              => [
                [
                    'weaponTwo'     => Weapon::FILTER_WEAPON_TWO_YES,
                    'numberWeapons' => $this->getFilterWeaponTwos($filter, Weapon::FILTER_WEAPON_TWO_YES)
                ],
                [
                    'weaponTwo'     => Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS,
                    'numberWeapons' => $this->getFilterWeaponTwos($filter, Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS)
                ],
                [
                    'weaponTwo'     => Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS,
                    'numberWeapons' => $this->getFilterWeaponTwos($filter, Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS)
                ],
                ['weaponTwo' => Weapon::FILTER_WEAPON_TWO_NO, 'numberWeapons' => $this->getFilterWeaponTwos($filter, Weapon::FILTER_WEAPON_TWO_NO)],
            ],
            'summary'                       => $this->security->isGranted(Weapon::PERMISSION_WEAPON_OWN) ? $this->getSummary($filter) : null,
            'totalNames'                    => $this->getTotalNames(),
            'weapons'                       => $this->getWeapons($filter)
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

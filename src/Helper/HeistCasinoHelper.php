<?php

namespace App\Helper;

use App\Entity\HeistCasino;
use App\Enum\HeistCasinoApproach;
use App\Enum\HeistCasinoDifficulty;
use App\Repository\HeistCasinoRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;

readonly class HeistCasinoHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private HeistCasinoRepository $heistCasinoRepository, private VehicleHelper $vehicleHelper,
        private WeaponHelper $weaponHelper,
    ) {
    }

    /**
     * @return list<HeistCasinoApproach>
     */
    public function getApproaches(): array
    {
        return [
            HeistCasinoApproach::CUNNING,
            HeistCasinoApproach::STEALTHY,
            HeistCasinoApproach::BRUTAL,
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getApproachLabel(string $approach): string
    {
        return $this->configurationHelper->mbUcfirst($this->configurationHelper->getTranslateLocale(HeistCasinoApproach::from($approach)));
    }

    /**
     * @return list<HeistCasinoDifficulty>
     */
    public function getDifficulties(): array
    {
        return [
            HeistCasinoDifficulty::NORMAL,
            HeistCasinoDifficulty::HARD,
        ];
    }

    /**
     * @return list<array{id: int, name: string, percent: string, vehicles: list<string>}>
     *
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoDrivers(): array
    {
        $heistCasinoDrivers = [];

        foreach ($this->heistCasinoRepository->findDrivers() as $heistCasinoDriver) {
            $vehicles = [];

            foreach (array_filter(explode('+', (string) $heistCasinoDriver['heistCasinoDriverVehicles'])) as $vehicleId) {
                $vehicles[] = $this->vehicleHelper->getNameAndAverageVehicle((int) $vehicleId);
            }

            $heistCasinoDrivers[] = [
                'id' => (int) $heistCasinoDriver['id'],
                'name' => (string) $heistCasinoDriver['name'],
                'percent' => $this->configurationHelper->formatPercent($heistCasinoDriver['percent'], 2, true),
                'vehicles' => $vehicles,
            ];
        }

        return $heistCasinoDrivers;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoHackers(): array
    {
        return $this->heistCasinoRepository->findHackers();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoMainLoots(): array
    {
        return $this->heistCasinoRepository->findMainLoots($this->configurationHelper->getUser()->getLocale()->id);
    }

    /**
     * @return list<array{approaches: list<array{label: string, weapons: list<string>}>, id: int, name: string, percent: string}>
     *
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoGunmen(): array
    {
        $heistCasinoGunmen = [];

        foreach ($this->heistCasinoRepository->findGunmen() as $heistCasinoGunman) {
            $weaponsByApproach = [];

            foreach (array_filter(explode('+', (string) $heistCasinoGunman['heistCasinoGunmanWeapons'])) as $weapon) {
                [$weaponId, $approach] = explode(':', $weapon);
                $weaponsByApproach[$approach][] = $this->weaponHelper->getNameAndAverageWeapon((int) $weaponId);
            }

            $approaches = [];

            foreach ($weaponsByApproach as $approach => $weapons) {
                $approaches[] = ['label' => $this->getApproachLabel((string) $approach), 'weapons' => $weapons];
            }

            $heistCasinoGunmen[] = [
                'approaches' => $approaches,
                'id' => (int) $heistCasinoGunman['id'],
                'name' => (string) $heistCasinoGunman['name'],
                'percent' => $this->configurationHelper->formatPercent($heistCasinoGunman['percent'], 2, true),
            ];
        }

        return $heistCasinoGunmen;
    }

    /**
     * @throws DoctrineDBALException
     */
    public function isValidValue(string $place, ?string $value): bool
    {
        if (null === $value) {
            return true;
        }

        return match ($place) {
            'approach' => null !== HeistCasinoApproach::tryFrom($value),
            'difficulty' => null !== HeistCasinoDifficulty::tryFrom($value),
            'driver_id', 'gunman_id', 'hacker_id', 'main_loot_id' => $this->heistCasinoRepository->hasCrewOrLoot($place, $value),
            'first_time_in_week' => in_array($value, ['0', '1'], true),
            default => false,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function optimizeProfits(HeistCasino $heistCasino): array
    {
        if (HeistCasinoDifficulty::NORMAL == $heistCasino->getDifficulty()) {
            $amountEliteChallenge = 50000;
            $percentDifficulty = 1;
        } elseif (HeistCasinoDifficulty::HARD == $heistCasino->getDifficulty()) {
            $amountEliteChallenge = 100000;
            $percentDifficulty = 1.1;
        } else {
            $amountEliteChallenge = 0;
            $percentDifficulty = 1;
        }

        if (null !== $heistCasino->isFirstTimeInWeek() && !$heistCasino->isFirstTimeInWeek()) {
            $percentDifficulty /= 4;
        }

        return [
            'amountEliteChallenge' => $amountEliteChallenge,
            'total' => $heistCasino->getMainLoot()?->getPrice() * $percentDifficulty,
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function reset(): void
    {
        $this->heistCasinoRepository->reset($this->configurationHelper->getUser()->id);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateChoice(string $place, ?string $value): void
    {
        $this->heistCasinoRepository->updateChoice($this->configurationHelper->getUser()->id, $place, $value);
    }
}

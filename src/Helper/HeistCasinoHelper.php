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
        private WeaponHelper        $weaponHelper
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
            HeistCasinoApproach::BRUTAL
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
            HeistCasinoDifficulty::HARD
        ];
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoDrivers(): array
    {
        if (!empty($heistCasinoDrivers = $this->heistCasinoRepository->findDrivers())) {
            foreach ($heistCasinoDrivers as $keyHeistCasinoDriver => $heistCasinoDriver) {
                $heistCasinoDriverVehicles = explode('+', $heistCasinoDriver['heistCasinoDriverVehicles']);

                $heistCasinoDrivers[$keyHeistCasinoDriver]['heistCasinoDriverVehicles'] = '
                    <tr>
                        <td>' . htmlspecialchars((string)$heistCasinoDriver['name'], ENT_QUOTES) . '</td>
                        <td>' . $this->configurationHelper->formatPercent($heistCasinoDriver['percent'], 2, true) . '</td>
                        <td>
                ';

                $first = true;

                foreach ($heistCasinoDriverVehicles as $heistCasinoDriverVehicle) {
                    if (!$first) {
                        $heistCasinoDrivers[$keyHeistCasinoDriver]['heistCasinoDriverVehicles'] .= ' / ';
                    }

                    $first = false;

                    $heistCasinoDrivers[$keyHeistCasinoDriver]['heistCasinoDriverVehicles'] .= htmlspecialchars($this->vehicleHelper->getNameAndAverageVehicle((int)$heistCasinoDriverVehicle), ENT_QUOTES);
                }

                $heistCasinoDrivers[$keyHeistCasinoDriver]['heistCasinoDriverVehicles'] .= '</td></tr>';
            }
        }

        return $heistCasinoDrivers;
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoHackers(): array
    {
        return $this->heistCasinoRepository->findHackers();
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoMainLoots(): array
    {
        return $this->heistCasinoRepository->findMainLoots($this->configurationHelper->getUser()->getLocale()->id);
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getHeistCasinoGunmen(): array
    {
        if (!empty($heistCasinoGunmen = $this->heistCasinoRepository->findGunmen())) {
            foreach ($heistCasinoGunmen as $keyHeistCasinoGunman => $heistCasinoGunman) {
                $heistCasinoGunmanWeapons = explode('+', $heistCasinoGunman['heistCasinoGunmanWeapons']);

                $heistCasinoGunmanWeapon         = explode(':', $heistCasinoGunmanWeapons[0]);
                $heistCasinoGunmanWeaponApproach = $heistCasinoGunmanWeapon[1];

                $heistCasinoGunmen[$keyHeistCasinoGunman]['heistCasinoGunmanWeapons'] = '
                    <tr>
                        <td rowspan="' . count($this->getApproaches()) . '">' . htmlspecialchars((string)$heistCasinoGunman['name'], ENT_QUOTES) . '</td>
                        <td rowspan="' . count($this->getApproaches()) . '">' . $this->configurationHelper->formatPercent($heistCasinoGunman['percent'], 2, true) . '</td>
                ';

                $first = true;

                foreach ($heistCasinoGunmanWeapons as $keyHeistCasinoGunmanWeapon => $heistCasinoGunmanWeapon) {
                    $heistCasinoGunmanWeapon         = explode(':', $heistCasinoGunmanWeapons[$keyHeistCasinoGunmanWeapon]);
                    $heistCasinoGunmanWeaponWeaponId = $heistCasinoGunmanWeapon[0];

                    if ($heistCasinoGunmanWeaponApproach != $heistCasinoGunmanWeapon[1]) {
                        $heistCasinoGunmanWeaponApproach = $heistCasinoGunmanWeapon[1];

                        $heistCasinoGunmen[$keyHeistCasinoGunman]['heistCasinoGunmanWeapons'] .= '
                            </td></tr><tr></td><td>' . $this->getApproachLabel($heistCasinoGunmanWeaponApproach) . '</td><td>
                        ';
                    } else {
                        if (!$first) {
                            $heistCasinoGunmen[$keyHeistCasinoGunman]['heistCasinoGunmanWeapons'] .= ' / ';
                        } else {
                            $heistCasinoGunmen[$keyHeistCasinoGunman]['heistCasinoGunmanWeapons'] .= '
                                <td>' . $this->getApproachLabel($heistCasinoGunmanWeaponApproach) . '</td><td>
                            ';
                        }
                    }

                    $first = false;

                    $heistCasinoGunmen[$keyHeistCasinoGunman]['heistCasinoGunmanWeapons'] .= htmlspecialchars($this->weaponHelper->getNameAndAverageWeapon((int)$heistCasinoGunmanWeaponWeaponId), ENT_QUOTES);
                }
            }
        }

        return $heistCasinoGunmen;
    }

    /**
     * @throws DoctrineDBALException
     */
    public function isValidValue(string $place, ?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        return match ($place) {
            'approach'           => HeistCasinoApproach::tryFrom($value) !== null,
            'difficulty'         => HeistCasinoDifficulty::tryFrom($value) !== null,
            'driver_id', 'gunman_id', 'hacker_id', 'main_loot_id' => $this->heistCasinoRepository->hasCrewOrLoot($place, $value),
            'first_time_in_week' => in_array($value, ['0', '1'], true),
            default              => false
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function optimizeProfits(HeistCasino $heistCasino): array
    {
        if ($heistCasino->getDifficulty() == HeistCasinoDifficulty::NORMAL) {
            $amountEliteChallenge = 50000;
            $percentDifficulty    = 1;
        } elseif ($heistCasino->getDifficulty() == HeistCasinoDifficulty::HARD) {
            $amountEliteChallenge = 100000;
            $percentDifficulty    = 1.1;
        } else {
            $amountEliteChallenge = 0;
            $percentDifficulty    = 1;
        }

        if ($heistCasino->isFirstTimeInWeek() !== null && !$heistCasino->isFirstTimeInWeek()) {
            $percentDifficulty /= 4;
        }

        return [
            'amountEliteChallenge' => $amountEliteChallenge,
            'total'                => $heistCasino->getMainLoot()?->getPrice() * $percentDifficulty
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

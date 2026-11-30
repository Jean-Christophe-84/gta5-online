<?php

namespace App\Helper;

use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class VehicleClassHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private EntityManagerInterface $entityManager, private ParameterBagInterface $parameterBag,
        private RequestStack        $requestStack, private Security $security
    ) {
    }

    /**
     * Supprime l'élément avec ses données propres : à n'appeler que si getDeletion() ne renvoie aucun blocage
     *
     * @throws DoctrineDBALException
     */
    public function delete(int $vehicleClassId): void
    {
        $this->configurationHelper->deleteRows(
            [
                "DELETE FROM vehicle_class_locale WHERE vehicle_class_id = :id",
                "DELETE FROM vehicle_class WHERE id = :id"
            ],
            $vehicleClassId
        );
    }

    /**
     * Éléments liés qui bloquent la suppression, et ce qu'elle retirera aux utilisateurs
     *
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $vehicleClassId): array
    {
        return [
            'blockers' => $this->configurationHelper->getDeletionBlockers(
                [
                    'vehicles' => "SELECT vehicle.name FROM vehicle_vehicle_class INNER JOIN vehicle ON vehicle.id = vehicle_vehicle_class.vehicle_id WHERE vehicle_vehicle_class.vehicle_class_id = :id ORDER BY vehicle.name"
                ],
                $vehicleClassId
            ),
            'warnings' => []
        ];
    }

    public function getFilter(bool $defaultFilter = false)
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('vehicleClass')) {
            return ['search' => '', 'page' => 1, 'order' => ['vehicle_class_locale-name' => 'ASC']];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->getVehicleClasses($this->getFilter($defaultFilter), true));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getVehicleClass(int $vehicleClassId): array|int
    {
        $query = "
            SELECT vehicle_class_locale.vehicle_class_id AS id, vehicle_class_locale.name, vehicle_class.bicycle
            FROM vehicle_class_locale
            INNER JOIN vehicle_class ON vehicle_class.id = vehicle_class_locale.vehicle_class_id
            WHERE vehicle_class_locale.vehicle_class_id = :vehicleClassId AND vehicle_class_locale.locale_id = :localeId
            LIMIT 1
        ";

        $statement = $this->entityManager->getConnection()->prepare($query);
        $statement->bindValue('vehicleClassId', $vehicleClassId);
        $statement->bindValue('localeId', $this->security->getUser()->getLocale()->id);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getVehicleClasses(array $filter, bool $count = false): array|int
    {
        $perPage = $this->parameterBag->get('per_page');
        $values  = $filter['search'] ? explode(' ', $filter['search']) : [];

        if ($count) {
            $query = "SELECT COUNT(DISTINCT vehicle_class_locale.vehicle_class_id) AS count";
        } else {
            $query = "SELECT vehicle_class_locale.vehicle_class_id AS id, vehicle_class_locale.name, vehicle_class.bicycle";
        }

        $query .= "
            FROM vehicle_class_locale
            INNER JOIN vehicle_class ON vehicle_class.id = vehicle_class_locale.vehicle_class_id
            WHERE vehicle_class_locale.locale_id = :localeId
        ";

        foreach ($values as $key => $value) {
            $query .= " AND vehicle_class_locale.name LIKE :search_" . $key;
        }

        if (!$count && !empty($filter['order'])) {
            $query .= $this->configurationHelper->getOrderBy($query, $filter['order']);
        }

        $query .= $count ? "" : " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));

        $statement = $this->entityManager->getConnection()->prepare($query);
        $statement->bindValue('localeId', $this->security->getUser()->getLocale()->id);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        if ($count) {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * Une page au-delà de la dernière (après un filtre ou une suppression) revient à la première
     *
     * @throws DoctrineDBALException
     */
    private function keepPageInRange(array $filter): array
    {
        if ($filter['page'] > 1 && $this->getVehicleClasses($filter, true) <= ($filter['page'] - 1) * $this->parameterBag->get('per_page')) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('vehicleClass', $filter);
        }

        return $filter;
    }
}

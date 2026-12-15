<?php

namespace App\Repository;

use App\Entity\BusinessGood;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BusinessGood>
 */
class BusinessGoodRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BusinessGood::class, $orderByBuilder);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $businessGoodId): void
    {
        $this->deleteRows(
            [
                "DELETE FROM business_good_locale WHERE business_good_id = :id",
                "DELETE FROM business_good WHERE id = :id"
            ],
            $businessGoodId
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $localeId, int $perPage, bool $count = false): array|int
    {
        $values  = $filter['search'] ? explode(' ', $filter['search']) : [];

        if ($count) {
            $query = "SELECT COUNT(DISTINCT business_good.id) AS count";
        } else {
            $query = "
                SELECT business_good.id AS id, business.id AS businessId, business_locale.name AS businessName,
                business_good_locale.additional_informations AS additionalInformations, business_good.stock_dealer AS stockDealer,
                business_good.stock_dealer_total AS stockDealerTotal, business_good.cost_of_restock AS costOfRestock,
                business_good.replenishment_rate AS replenishmentRate,
                business_good.replenishment_rate_with_upgraded_equipment AS replenishmentRateWithUpgradedEquipment,
                business_good.replenishment_rate_with_upgraded_staff AS replenishmentRateWithUpgradedStaff,
                business_good.replenishment_rate_with_upgraded_equipment_and_staff AS replenishmentRateWithUpgradedEquipmentAndStaff,
                business_good.sale AS sale, business_good.sale_with_upgraded_equipment AS saleWithUpgradedEquipment,
                business_good.sale_with_upgraded_staff AS saleWithUpgradedStaff,
                business_good.sale_with_upgraded_equipment_and_staff AS saleWithUpgradedEquipmentAndStaff,
                business_good.time_for_restock AS timeForRestock, business_good.time_for_restock_with_upgraded_equipment AS timeForRestockWithUpgradedEquipment,
                business_good.time_for_restock_with_upgraded_staff AS timeForRestockWithUpgradedStaff,
                business_good.time_for_restock_with_upgraded_equipment_and_staff AS timeForRestockWithUpgradedEquipmentAndStaff
            ";
        }

        $query .= "
            FROM business_good
            LEFT JOIN business_good_locale ON business_good_locale.business_good_id = business_good.id AND business_good_locale.locale_id = :localeId
            LEFT JOIN business ON business.id = business_good.business_id
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
        ";

        foreach ($values as $key => $value) {
            if ($key) {
                $query .= " AND (business_locale.name LIKE :search_" . $key . " OR business_good_locale.additional_informations LIKE :search_" . $key . ")";
            } else {
                $query .= " WHERE (business_locale.name LIKE :search_" . $key . " OR business_good_locale.additional_informations LIKE :search_" . $key . ")";
            }
        }

        $query .= $count ? "" : " GROUP BY business_good.id";

        if (!$count && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build($query, $filter['order']);
        }

        $query .= $count ? "" : " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        if ($count) {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    public function findOneTranslated(int $businessGoodId, int $localeId): array|int
    {
        $query = "
            SELECT business_good.id AS id, business.id AS businessId, business_locale.name AS businessName,
                   business_good_locale.additional_informations AS additionalInformations, business_good.stock_dealer AS stockDealer,
                   business_good.stock_dealer_total AS stockDealerTotal, business_good.cost_of_restock AS costOfRestock,
                   business_good.replenishment_rate AS replenishmentRate,
                   business_good.replenishment_rate_with_upgraded_equipment AS replenishmentRateWithUpgradedEquipment,
                   business_good.replenishment_rate_with_upgraded_staff AS replenishmentRateWithUpgradedStaff,
                   business_good.replenishment_rate_with_upgraded_equipment_and_staff AS replenishmentRateWithUpgradedEquipmentAndStaff,
                   business_good.sale AS sale, business_good.sale_with_upgraded_equipment AS saleWithUpgradedEquipment,
                   business_good.sale_with_upgraded_staff AS saleWithUpgradedStaff,
                   business_good.sale_with_upgraded_equipment_and_staff AS saleWithUpgradedEquipmentAndStaff,
                   business_good.time_for_restock AS timeForRestock,
                   business_good.time_for_restock_with_upgraded_equipment AS timeForRestockWithUpgradedEquipment,
                   business_good.time_for_restock_with_upgraded_staff AS timeForRestockWithUpgradedStaff,
                   business_good.time_for_restock_with_upgraded_equipment_and_staff AS timeForRestockWithUpgradedEquipmentAndStaff
            FROM business_good
            LEFT JOIN business_good_locale ON business_good_locale.business_good_id = business_good.id AND business_good_locale.locale_id = :localeId
            LEFT JOIN business ON business.id = business_good.business_id
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
            WHERE business_good.id = :businessGoodId
            LIMIT 1
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('businessGoodId', $businessGoodId);
        $statement->bindValue('localeId', $localeId);

        return $statement->executeQuery()->fetchAssociative();
    }
}

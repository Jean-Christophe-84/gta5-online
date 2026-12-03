<?php

declare(strict_types=1);

namespace App\Controller\VehicleManufacturer;

use App\Entity\VehicleManufacturer;
use App\Helper\VehicleManufacturerHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class GetController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/vehicle-manufacturer/get', name: 'get_vehicle-manufacturer')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getVehicleManufacturer(
        ReferenceListResponder $referenceListResponder, Request $request, VehicleManufacturerHelper $vehicleManufacturerHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $vehicleManufacturerHelper,
            [
                'add'    => VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_ADD,
                'delete' => VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_DELETE,
                'edit'   => VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_EDIT
            ],
            $request
        );
    }
}

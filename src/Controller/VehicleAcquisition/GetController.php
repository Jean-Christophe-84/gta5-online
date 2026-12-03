<?php

declare(strict_types=1);

namespace App\Controller\VehicleAcquisition;

use App\Entity\VehicleAcquisition;
use App\Helper\VehicleAcquisitionHelper;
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
    #[Route(path: '/vehicle-acquisition/get', name: 'get_vehicle-acquisition')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getVehicleAcquisition(
        ReferenceListResponder $referenceListResponder, Request $request, VehicleAcquisitionHelper $vehicleAcquisitionHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $vehicleAcquisitionHelper,
            [
                'add'    => VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_ADD,
                'delete' => VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_DELETE,
                'edit'   => VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_EDIT
            ],
            $request
        );
    }
}

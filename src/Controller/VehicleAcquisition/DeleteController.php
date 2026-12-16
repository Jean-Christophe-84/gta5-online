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

class DeleteController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/vehicle-acquisition/delete', name: 'delete_vehicle-acquisition', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function delete(
        ReferenceListResponder $referenceListResponder, Request $request, VehicleAcquisitionHelper $vehicleAcquisitionHelper,
    ): JsonResponse {
        return $referenceListResponder->delete($vehicleAcquisitionHelper, VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_DELETE, $request);
    }
}

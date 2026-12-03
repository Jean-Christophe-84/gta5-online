<?php

declare(strict_types=1);

namespace App\Controller\VehicleClass;

use App\Entity\VehicleClass;
use App\Helper\VehicleClassHelper;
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
    #[Route(path: '/vehicle-class/delete', name: 'delete_vehicle-class', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function delete(ReferenceListResponder $referenceListResponder, Request $request, VehicleClassHelper $vehicleClassHelper): JsonResponse
    {
        return $referenceListResponder->delete($vehicleClassHelper, VehicleClass::PERMISSION_VEHICLE_CLASS_DELETE, $request);
    }
}

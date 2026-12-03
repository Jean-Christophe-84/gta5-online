<?php

declare(strict_types=1);

namespace App\Controller\VehicleManufacturer;

use App\Entity\VehicleManufacturer;
use App\Helper\VehicleManufacturerHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/vehicle-manufacturers', name: 'vehicle-manufacturers')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ReferenceListResponder $referenceListResponder, VehicleManufacturerHelper $vehicleManufacturerHelper): Response
    {
        return $referenceListResponder->index($vehicleManufacturerHelper, VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_VIEW);
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\VehicleAcquisition;

use App\Entity\VehicleAcquisition;
use App\Helper\VehicleAcquisitionHelper;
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
    #[Route(path: '/vehicle-acquisitions', name: 'vehicle-acquisitions')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ReferenceListResponder $referenceListResponder, VehicleAcquisitionHelper $vehicleAcquisitionHelper): Response
    {
        return $referenceListResponder->index($vehicleAcquisitionHelper, VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_VIEW);
    }
}

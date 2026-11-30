<?php

namespace App\Controller\VehicleClass;

use App\Entity\VehicleClass;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleClassHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle-classes', name: 'vehicle-classes')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ConfigurationHelper $configurationHelper, VehicleClassHelper $vehicleClassHelper): Response
    {
        if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_VIEW)) {
            throw new AccessDeniedHttpException(ucfirst($configurationHelper->getTranslateLocale("you_are_not_allowed_to_access_this_page")));
        }

        $filter = $vehicleClassHelper->getFilter();

        return $this->render(
            'VehicleClass/index.html.twig',
            [
                'filter'             => $filter,
                'totalNames'         => $vehicleClassHelper->getTotalNames(),
                'vehicleClasses' => $vehicleClassHelper->getVehicleClasses($filter)
            ]
        );
    }
}

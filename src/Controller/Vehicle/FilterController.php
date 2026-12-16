<?php

declare(strict_types=1);

namespace App\Controller\Vehicle;

use App\Entity\Vehicle;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FilterController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle/filter', name: 'filter_vehicle')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function filter(ConfigurationHelper $configurationHelper, Request $request, VehicleHelper $vehicleHelper): Response
    {
        if (!$this->isGranted(Vehicle::PERMISSION_VEHICLE_VIEW)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $vehicleHelper->saveFilter($request->query);

        $parameters = $vehicleHelper->getParameters($vehicleHelper->getFilter());

        return new JsonResponse(
            [
                'filter'    => $this->renderView('Vehicle/_partial/filter.html.twig', $parameters),
                'filterTwo' => $this->renderView('Vehicle/_partial/filter_two.html.twig', $parameters),
                'success'   => true,
                'summary'   => $this->renderView('_partial/summary.html.twig', ['entity' => 'vehicles', 'summary' => $parameters['summary']]),
                'template'  => $this->renderView('Vehicle/_partial/template.html.twig', $parameters),
                'vehicles'  => $parameters['vehicles']
            ]
        );
    }
}

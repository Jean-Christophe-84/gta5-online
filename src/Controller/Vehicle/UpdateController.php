<?php

declare(strict_types=1);

namespace App\Controller\Vehicle;

use App\Entity\Vehicle;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleHelper;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UpdateController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle/update', name: 'update_vehicle', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function update(
        ConfigurationHelper $configurationHelper, ErrorResponder $errorResponder, Request $request, VehicleHelper $vehicleHelper
    ): Response {
        if (!$this->isGranted(Vehicle::PERMISSION_VEHICLE_OWN)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $vehicle = $vehicleHelper->getVehicle((int)$request->request->get('vehicleId'));

        if (!$vehicle) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_technical_error_occurred')), 'success' => false]);
        }

        try {
            $vehicleHelper->updateOwnership(
                (int)$request->request->get('vehicleId'), (bool)$request->request->get('owned'), (int)$request->request->get('propertyId') ? : null,
                (int)$request->request->get('wantedPropertyId') ? : null
            );

            $parameters = $vehicleHelper->getParameters($vehicleHelper->getFilter());

            return new JsonResponse(
                [
                    'filter'    => $this->renderView('Vehicle/_partial/filter.html.twig', $parameters),
                    'filterTwo' => $this->renderView('Vehicle/_partial/filter_two.html.twig', $parameters),
                    'message'   => ucfirst(
                        $configurationHelper->getTranslateLocale('success_vehicle_list', ['name' => $vehicle['name']])
                    ),
                    'success'   => true,
                    'summary'   => $this->renderView('_partial/summary.html.twig', ['entity' => 'vehicles', 'summary' => $parameters['summary']]),
                    'template'  => $this->renderView('Vehicle/_partial/template.html.twig', $parameters),
                    'vehicles'  => $parameters['vehicles']
                ]
            );
        } catch (Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale('error_vehicle_list', ['name' => $vehicle['name']])
            );

            return $errorResponder->json($exception, $message);
        }
    }
}

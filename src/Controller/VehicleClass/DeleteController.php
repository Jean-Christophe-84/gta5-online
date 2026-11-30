<?php

namespace App\Controller\VehicleClass;

use App\Entity\VehicleClass;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleClassHelper;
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

class DeleteController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle-class/delete', name: 'delete_vehicle-class', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function delete(
        ConfigurationHelper $configurationHelper, ErrorResponder $errorResponder, Request $request, VehicleClassHelper $vehicleClassHelper
    ): Response {
        if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_DELETE)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $vehicleClassId = (int)$request->request->get('vehicleClassId');

        if (!$vehicleClass = $vehicleClassHelper->getVehicleClass($vehicleClassId)) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_technical_error_occurred')), 'success' => false]);
        }

        if (!empty($vehicleClassHelper->getDeletion($vehicleClassId)['blockers'])) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('deletion_impossible')), 'success' => false]);
        }

        try {
            $vehicleClassHelper->delete($vehicleClassId);

            $filter = $vehicleClassHelper->getFilter();

            return new JsonResponse(
                [
                    'filter'             => $this->renderView('VehicleClass/_partial/filter.html.twig', ['filter' => $filter]),
                    'message'            => ucfirst($configurationHelper->getTranslateLocale('success_vehicle_class_delete', ['name' => $vehicleClass['name']])),
                    'success'            => true,
                    'template'           => $this->renderView(
                        'VehicleClass/_partial/template.html.twig',
                        [
                            'filter'             => $filter,
                            'totalNames'         => $vehicleClassHelper->getTotalNames(),
                            'vehicleClasses' => $vehicleClassHelper->getVehicleClasses($filter)
                        ]
                    ),
                    'vehicleClasses' => $vehicleClassHelper->getVehicleClasses($filter)
                ]
            );
        } catch (Exception $exception) {
            $message = ucfirst($configurationHelper->getTranslateLocale('error_vehicle_class_delete', ['name' => $vehicleClass['name']]));

            return $errorResponder->json($exception, $message);
        }
    }
}

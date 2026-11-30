<?php

namespace App\Controller\VehicleClass;

use App\Entity\VehicleClass;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleClassHelper;
use App\Service\DeletionResponder;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class GetController extends AbstractController
{
    /**
     * @throws Exception
     */
    #[Route(path: '/vehicle-class/get', name: 'get_vehicle-class')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getVehicleClass(
        ConfigurationHelper     $configurationHelper, DeletionResponder $deletionResponder, Request $request,
        VehicleClassHelper $vehicleClassHelper
    ): Response {
        $delete = $request->query->getBoolean('delete');

        if ($request->query->get('vehicleClassId')) {
            if (!$this->isGranted($delete ? VehicleClass::PERMISSION_VEHICLE_CLASS_DELETE : VehicleClass::PERMISSION_VEHICLE_CLASS_EDIT)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $vehicleClass = $vehicleClassHelper->getVehicleClass($request->query->get('vehicleClassId'));
        } else {
            if ($delete || !$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_ADD)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $vehicleClass = null;
        }

        $template = $this->renderView('VehicleClass/_partial/body.html.twig', ['vehicleClass' => $vehicleClass]);

        if ($delete) {
            return $deletionResponder->json($template, $vehicleClassHelper->getDeletion((int)$request->query->get('vehicleClassId')));
        }

        return new JsonResponse(['success' => true, 'template' => $template]);
    }
}

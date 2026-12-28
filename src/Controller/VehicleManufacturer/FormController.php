<?php

namespace App\Controller\VehicleManufacturer;

use App\Entity\VehicleManufacturer;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleManufacturerHelper;
use App\Repository\VehicleManufacturerRepository;
use App\Service\ErrorResponder;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FormController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle-manufacturer/form', name: 'form_vehicle-manufacturer', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        ReferenceListResponder $referenceListResponder, Request $request, VehicleManufacturerHelper $vehicleManufacturerHelper,
        VehicleManufacturerRepository $vehicleManufacturerRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('vehicleManufacturerId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleManufacturer =
                    $vehicleManufacturerRepository->find($request->request->get('vehicleManufacturerId'));
            } else {
                if (!$this->isGranted(VehicleManufacturer::PERMISSION_VEHICLE_MANUFACTURER_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleManufacturer = new VehicleManufacturer();
            }
            $vehicleManufacturer->setName(trim($request->request->get('name')));
            $vehicleManufacturer->setRealName(trim($request->request->get('realName')));

            $entityManager->persist($vehicleManufacturer);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $vehicleManufacturerHelper, 'success_vehicle_manufacturer_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_vehicle_manufacturer_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}

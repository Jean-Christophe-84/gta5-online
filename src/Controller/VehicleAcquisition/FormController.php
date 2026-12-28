<?php

namespace App\Controller\VehicleAcquisition;

use App\Entity\VehicleAcquisition;
use App\Entity\VehicleAcquisitionLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleAcquisitionHelper;
use App\Repository\VehicleAcquisitionRepository;
use App\Service\EntityLocaleResolver;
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
    #[Route(path: '/vehicle-acquisition/form', name: 'form_vehicle-acquisition', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, ReferenceListResponder $referenceListResponder, Request $request,
        VehicleAcquisitionHelper $vehicleAcquisitionHelper, VehicleAcquisitionRepository $vehicleAcquisitionRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('vehicleAcquisitionId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleAcquisition = $vehicleAcquisitionRepository->find($request->request->get('vehicleAcquisitionId'));
            } else {
                if (!$this->isGranted(VehicleAcquisition::PERMISSION_VEHICLE_ACQUISITION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleAcquisition = new VehicleAcquisition();
            }

            $vehicleAcquisitionLocale = $entityLocaleResolver->resolve($vehicleAcquisition, VehicleAcquisitionLocale::class);

            $vehicleAcquisitionLocale->setName(trim($request->request->get('name')));

            $vehicleAcquisition->setAcquirable((bool) $request->request->get('acquirable'));
            $vehicleAcquisition->setAvailable((bool) $request->request->get('available'));
            $vehicleAcquisition->setPromotion((bool) $request->request->get('promotion'));

            $entityManager->persist($vehicleAcquisitionLocale);
            $entityManager->persist($vehicleAcquisition);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $vehicleAcquisitionHelper, 'success_vehicle_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_vehicle_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}

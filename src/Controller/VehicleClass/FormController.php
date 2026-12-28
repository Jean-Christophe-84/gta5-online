<?php

namespace App\Controller\VehicleClass;

use App\Entity\VehicleClass;
use App\Entity\VehicleClassLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleClassHelper;
use App\Repository\VehicleClassRepository;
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
    #[Route(path: '/vehicle-class/form', name: 'form_vehicle-class', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, ReferenceListResponder $referenceListResponder, Request $request, VehicleClassHelper $vehicleClassHelper,
        VehicleClassRepository $vehicleClassRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('vehicleClassId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleClass = $vehicleClassRepository->find($request->request->get('vehicleClassId'));
            } else {
                if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $vehicleClass = new VehicleClass();
            }

            $vehicleClassLocale = $entityLocaleResolver->resolve($vehicleClass, VehicleClassLocale::class);
            $vehicleClassLocale->setName(trim($request->request->get('name')));

            $vehicleClass->setBicycle((bool) $request->request->get('bicycle'));

            $entityManager->persist($vehicleClassLocale);
            $entityManager->persist($vehicleClass);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $vehicleClassHelper, 'success_vehicle_class_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_vehicle_class_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}

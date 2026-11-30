<?php

namespace App\Controller\VehicleClass;

use App\Entity\Locale;
use App\Entity\User;
use App\Entity\VehicleClass;
use App\Entity\VehicleClassLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleClassHelper;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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
        ConfigurationHelper     $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder, Request $request,
        VehicleClassHelper $vehicleClassHelper
    ): Response {
        $type = $request->request->get('vehicleClassId') !== "" ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            /** @var User $user */
            $user = $this->getUser();

            if ($type === 'update') {
                if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_EDIT)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $vehicleClass = $entityManager->getRepository(VehicleClass::class)->find($request->request->get('vehicleClassId'));
            } else {
                if (!$this->isGranted(VehicleClass::PERMISSION_VEHICLE_CLASS_ADD)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $vehicleClass = new VehicleClass();
            }

            $locale = $entityManager->getRepository(Locale::class)->find($user->getLocale()->id);

            $vehicleClassLocale = $entityManager->getRepository(VehicleClassLocale::class)->findOneBy(
                ['vehicleClass' => $vehicleClass, 'locale' => $locale]
            );

            if (!$vehicleClassLocale instanceof VehicleClassLocale) {
                $vehicleClassLocale = new VehicleClassLocale();
                $vehicleClassLocale->setVehicleClass($vehicleClass);
                $vehicleClassLocale->setLocale($locale);
            }
            $vehicleClassLocale->setName(trim($request->request->get('name')));

            $vehicleClass->setBicycle((bool)$request->request->get('bicycle'));

            $entityManager->persist($vehicleClassLocale);
            $entityManager->persist($vehicleClass);
            $entityManager->flush();

            $filter = $vehicleClassHelper->getFilter();

            return new JsonResponse(
                [
                    'filter'             => $this->renderView('VehicleClass/_partial/filter.html.twig', ['filter' => $filter]),
                    'message'            => ucfirst(
                        $configurationHelper->getTranslateLocale(
                            'success_vehicle_class_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                        )
                    ),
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
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_vehicle_class_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}

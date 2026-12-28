<?php

namespace App\Controller\Vehicle;

use App\Entity\User;
use App\Entity\Vehicle;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleHelper;
use App\Repository\DeliveryMethodLocaleRepository;
use App\Repository\LocaleRepository;
use App\Repository\ModificationLocationLocaleRepository;
use App\Repository\StorageLocationLocaleRepository;
use App\Repository\TitleUpdateRepository;
use App\Repository\VehicleAcquisitionLocaleRepository;
use App\Repository\VehicleClassLocaleRepository;
use App\Repository\VehicleDrivetrainLocaleRepository;
use App\Repository\VehicleManufacturerRepository;
use App\Repository\VehicleRepository;
use App\Service\DeletionResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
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
     * @throws DoctrineDBALException
     */
    #[Route(path: '/vehicle/get', name: 'get_vehicle')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getVehicle(
        ConfigurationHelper $configurationHelper, DeletionResponder $deletionResponder,
        DeliveryMethodLocaleRepository $deliveryMethodLocaleRepository, LocaleRepository $localeRepository,
        ModificationLocationLocaleRepository $modificationLocationLocaleRepository, Request $request,
        StorageLocationLocaleRepository $storageLocationLocaleRepository, TitleUpdateRepository $titleUpdateRepository,
        VehicleAcquisitionLocaleRepository $vehicleAcquisitionLocaleRepository, VehicleClassLocaleRepository $vehicleClassLocaleRepository,
        VehicleDrivetrainLocaleRepository $vehicleDrivetrainLocaleRepository, VehicleHelper $vehicleHelper,
        VehicleManufacturerRepository $vehicleManufacturerRepository, VehicleRepository $vehicleRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $delete = $request->query->getBoolean('delete');

        if ($request->query->get('vehicleId')) {
            if (!$this->isGranted($delete ? Vehicle::PERMISSION_VEHICLE_DELETE : Vehicle::PERMISSION_VEHICLE_EDIT)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $vehicle = $vehicleHelper->getVehicle($request->query->getInt('vehicleId'));
            $copy = false;
        } elseif ($request->query->get('vehicleCopyId')) {
            if ($delete || !$this->isGranted(Vehicle::PERMISSION_VEHICLE_ADD)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $vehicle = $vehicleHelper->getVehicle($request->query->getInt('vehicleCopyId'));
            $copy = true;
        } else {
            if ($delete || !$this->isGranted(Vehicle::PERMISSION_VEHICLE_ADD)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $vehicle = null;
            $copy = false;
        }

        $locale = $localeRepository->find($user->getLocale()->id);

        $template = $this->renderView(
            'Vehicle/_partial/body.html.twig',
            [
                'copy' => $copy,
                'deliveryMethodLocales' => $deliveryMethodLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'modificationLocationLocales' => $modificationLocationLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'properties' => $vehicleHelper->getProperties(),
                'wantedProperties' => $vehicleHelper->getWantedProperties(),
                'storageLocationLocales' => $storageLocationLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'titleUpdates' => $titleUpdateRepository->findBy([], ['name' => 'ASC']),
                'vehicle' => $vehicle,
                'vehicleAcquisitionLocales' => $vehicleAcquisitionLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'vehicleClassLocales' => $vehicleClassLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'vehicleDrivetrainLocales' => $vehicleDrivetrainLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'vehicleManufacturers' => $vehicleManufacturerRepository->findBy([], ['name' => 'ASC']),
                'vehicleOnes' => $vehicleRepository->findBy([], ['name' => 'ASC']),
            ]
        );

        if ($delete) {
            return $deletionResponder->json($template, $vehicleHelper->getDeletion((int) $request->query->get('vehicleId')));
        }

        return new JsonResponse(['success' => true, 'template' => $template]);
    }
}
